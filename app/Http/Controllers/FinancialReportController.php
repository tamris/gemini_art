<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\Order;
use App\Services\FinancialReportExcelExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Laporan Keuangan & Laba Rugi khusus diakses oleh Owner
        if (!$user->isOwner()) {
            abort(403, 'Akses Laporan Keuangan & Laba Rugi hanya diizinkan untuk Owner.');
        }

        $data = $this->buildReportData($request, false);

        return view('reports.finance', $data);
    }

    public function exportExcel(Request $request, FinancialReportExcelExporter $exporter): StreamedResponse
    {
        $user = Auth::user();

        if (!$user->isOwner()) {
            abort(403, 'Akses unduh Laporan Keuangan hanya diizinkan untuk Owner.');
        }

        $data = $this->buildReportData($request, true);
        $spreadsheet = $exporter->build($data, $user);

        $branchSlug = $data['selectedBranch']
            ? Str::slug($data['selectedBranch']->code, '_')
            : 'Semua_Cabang';
        $dateRangeSlug = $data['startDate']->format('Ymd') . '-' . $data['endDate']->format('Ymd');
        $filename = "Laporan_Keuangan_Gemini_Art_{$branchSlug}_{$dateRangeSlug}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(true);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Build complete financial report dataset shared by both screen view and Excel export.
     *
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request, bool $forExport = false): array
    {
        $branches = Branch::all();

        // 1. Branch Authorization & Selection
        if ($request->filled('branch_id')) {
            $branchId = (int) $request->branch_id;
            $selectedBranch = Branch::find($branchId);
        } else {
            $branchId = null; // All branches consolidated
            $selectedBranch = null;
        }

        // 2. Period Filter Determination
        $period = $request->input('period', 'this_month');
        $now = Carbon::now();

        switch ($period) {
            case 'today':
                $startDate = Carbon::today()->startOfDay();
                $endDate = Carbon::today()->endOfDay();
                $periodLabel = 'Hari Ini (' . $startDate->translatedFormat('d M Y') . ')';
                break;

            case 'this_week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                $periodLabel = 'Minggu Ini (' . $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M Y') . ')';
                break;

            case 'last_month':
                $lastMonth = $now->copy()->subMonthNoOverflow();
                $startDate = $lastMonth->copy()->startOfMonth();
                $endDate = $lastMonth->copy()->endOfMonth();
                $periodLabel = 'Bulan Lalu (' . $startDate->translatedFormat('F Y') . ')';
                break;

            case 'this_year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                $periodLabel = 'Tahun Ini (' . $startDate->translatedFormat('Y') . ')';
                break;

            case 'custom':
                $startDate = $request->filled('date_from')
                    ? Carbon::parse($request->date_from)->startOfDay()
                    : $now->copy()->startOfMonth();
                $endDate = $request->filled('date_to')
                    ? Carbon::parse($request->date_to)->endOfDay()
                    : $now->copy()->endOfDay();
                if ($startDate->gt($endDate)) {
                    [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
                }
                $periodLabel = $startDate->translatedFormat('d M Y') . ' s/d ' . $endDate->translatedFormat('d M Y');
                break;

            case 'this_month':
            default:
                $period = 'this_month';
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                $periodLabel = 'Bulan Ini (' . $startDate->translatedFormat('F Y') . ')';
                break;
        }

        // 3. Query Cash Movements for Revenue & Expense Calculations
        $baseMovementQuery = CashMovement::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($branchId) {
            $baseMovementQuery->where('branch_id', $branchId);
        }

        // Income breakdown
        $orderRevenue = (float) (clone $baseMovementQuery)
            ->where('type', 'in')
            ->whereIn('category', ['order_dp', 'order_settlement'])
            ->sum('amount');

        $retailPosRevenue = (float) (clone $baseMovementQuery)
            ->where('type', 'in')
            ->where('category', 'retail_pos')
            ->sum('amount');

        $otherIncome = (float) (clone $baseMovementQuery)
            ->where('type', 'in')
            ->whereNotIn('category', ['order_dp', 'order_settlement', 'retail_pos'])
            ->sum('amount');

        $totalRevenue = $orderRevenue + $retailPosRevenue;
        $totalCashIn = (float) (clone $baseMovementQuery)->where('type', 'in')->sum('amount');

        // Expense breakdown
        $operationalExpense = (float) (clone $baseMovementQuery)
            ->where('type', 'out')
            ->where('category', 'petty_cash_expense')
            ->sum('amount');

        $refundExpense = (float) (clone $baseMovementQuery)
            ->where('type', 'out')
            ->where('category', 'order_refund')
            ->sum('amount');

        $otherExpense = (float) (clone $baseMovementQuery)
            ->where('type', 'out')
            ->whereNotIn('category', ['petty_cash_expense', 'order_refund'])
            ->sum('amount');

        $totalOperatingExpense = $operationalExpense + $refundExpense + $otherExpense;
        $totalCashOut = (float) (clone $baseMovementQuery)->where('type', 'out')->sum('amount');

        // 3.1. HPP (Cost of Goods Sold / Biaya Modal Vendor) matched proportionally to cash received in period
        $cogsMetrics = $this->calculateCashMatchedCogs($startDate, $endDate, $branchId ? (int) $branchId : null);
        $totalCogs = $cogsMetrics['total_cogs'];
        $incompleteCostOrdersCount = $cogsMetrics['incomplete_orders_count'];
        $totalOrdersInPeriod = $cogsMetrics['paid_orders_count'];

        // Gross Profit (Laba Kotor = Omzet - HPP Modal)
        $grossProfit = $totalRevenue - $totalCogs;
        $grossProfitMargin = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0;

        // Net Real Profit (Laba Bersih Riil = Laba Kotor - Biaya Operasional)
        $netRealProfit = $grossProfit - $totalOperatingExpense;
        $netRealProfitMargin = $totalRevenue > 0 ? round(($netRealProfit / $totalRevenue) * 100, 1) : 0;

        // Sinkronisasi Laba Bersih Operasional agar selalu memperhitungkan HPP secara presisi
        $netOperatingProfit = $netRealProfit;
        $profitMargin = $netRealProfitMargin;
        $netCashFlow = $totalCashIn - $totalCashOut;

        // 4. Payment Channel Breakdown (Khusus pembayaran omset penjualan agar 100% klop dengan Total Omset)
        $revenueMovementQuery = (clone $baseMovementQuery)
            ->where('type', 'in')
            ->whereIn('category', ['order_dp', 'order_settlement', 'retail_pos']);

        $cashInCash = (float) (clone $revenueMovementQuery)->where('payment_method', 'cash')->sum('amount');
        $cashInQris = (float) (clone $revenueMovementQuery)->where('payment_method', 'qris')->sum('amount');
        $cashInTransfer = (float) (clone $revenueMovementQuery)->where('payment_method', 'transfer')->sum('amount');

        $paymentSplit = [
            'cash' => [
                'label' => 'Tunai (Kas Laci)',
                'amount' => $cashInCash,
                'percentage' => $totalRevenue > 0 ? round(($cashInCash / $totalRevenue) * 100, 1) : 0,
            ],
            'qris' => [
                'label' => 'QRIS Dinamis',
                'amount' => $cashInQris,
                'percentage' => $totalRevenue > 0 ? round(($cashInQris / $totalRevenue) * 100, 1) : 0,
            ],
            'transfer' => [
                'label' => 'Transfer Bank',
                'amount' => $cashInTransfer,
                'percentage' => $totalRevenue > 0 ? round(($cashInTransfer / $totalRevenue) * 100, 1) : 0,
            ],
        ];

        // 5. Outstanding Receivables (Laporan Piutang Pelanggan)
        $receivablesQuery = Order::query()
            ->where('work_status', '!=', 'canceled')
            ->whereIn('payment_status', ['partial_dp', 'unpaid'])
            ->whereRaw('total_amount > paid_amount');

        if ($branchId) {
            $receivablesQuery->where('branch_id', $branchId);
        }

        $totalReceivables = (float) (clone $receivablesQuery)->sum(DB::raw('total_amount - paid_amount'));
        $unpaidOrdersCount = (int) (clone $receivablesQuery)->count();
        $topUnpaidOrders = (clone $receivablesQuery)
            ->with(['branch', 'creator', 'designJob'])
            ->orderByRaw('(total_amount - paid_amount) DESC')
            ->take(8)
            ->get();

        $exportUnpaidOrders = $forExport
            ? (clone $receivablesQuery)
                ->with(['branch', 'creator', 'designJob'])
                ->orderByRaw('(total_amount - paid_amount) DESC')
                ->get()
            : collect();

        // 6. Multi-Branch Comparison (Khusus Owner / Konsolidasi)
        $branchComparison = [];
        if (!$branchId) {
            foreach ($branches as $b) {
                $bRevenue = (float) CashMovement::where('branch_id', $b->id)
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->where('type', 'in')
                    ->whereIn('category', ['order_dp', 'order_settlement', 'retail_pos'])
                    ->sum('amount');

                $bOut = (float) CashMovement::where('branch_id', $b->id)
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->where('type', 'out')
                    ->sum('amount');

                $bCogs = $this->calculateCashMatchedCogs($startDate, $endDate, $b->id)['total_cogs'];

                $bReceivables = (float) Order::where('branch_id', $b->id)
                    ->where('work_status', '!=', 'canceled')
                    ->whereIn('payment_status', ['partial_dp', 'unpaid'])
                    ->whereRaw('total_amount > paid_amount')
                    ->sum(DB::raw('total_amount - paid_amount'));

                $branchComparison[] = [
                    'branch' => $b,
                    'revenue' => $bRevenue,
                    'cogs' => $bCogs,
                    'expense' => $bOut,
                    'profit' => $bRevenue - $bCogs - $bOut,
                    'cash_balance' => $b->activeCashBalance(),
                    'receivables' => $bReceivables,
                ];
            }
        }

        // 7. Recent Transactions in Period (and Full Ledger for Excel Export)
        $recentTransactions = (clone $baseMovementQuery)
            ->with(['branch', 'user', 'order'])
            ->latest()
            ->take(15)
            ->get();

        $exportTransactions = $forExport
            ? (clone $baseMovementQuery)
                ->with(['branch', 'user', 'order'])
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        return compact(
            'branches',
            'selectedBranch',
            'branchId',
            'period',
            'startDate',
            'endDate',
            'periodLabel',
            'orderRevenue',
            'retailPosRevenue',
            'otherIncome',
            'totalRevenue',
            'totalCashIn',
            'operationalExpense',
            'refundExpense',
            'otherExpense',
            'totalOperatingExpense',
            'totalCashOut',
            'totalCogs',
            'incompleteCostOrdersCount',
            'totalOrdersInPeriod',
            'grossProfit',
            'grossProfitMargin',
            'netRealProfit',
            'netRealProfitMargin',
            'netOperatingProfit',
            'netCashFlow',
            'profitMargin',
            'paymentSplit',
            'totalReceivables',
            'unpaidOrdersCount',
            'topUnpaidOrders',
            'exportUnpaidOrders',
            'branchComparison',
            'recentTransactions',
            'exportTransactions'
        );
    }

    /**
     * Match COGS (HPP) proportionally to revenue cash received inside the reporting period.
     * Ensures cross-month settlements carry their corresponding vendor cost without double-counting.
     *
     * @return array{total_cogs: float, incomplete_orders_count: int, paid_orders_count: int}
     */
    private function calculateCashMatchedCogs(Carbon $startDate, Carbon $endDate, ?int $branchId = null): array
    {
        $movementQuery = CashMovement::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('type', 'in')
            ->whereIn('category', ['order_dp', 'order_settlement', 'retail_pos'])
            ->whereNotNull('order_id');

        if ($branchId !== null) {
            $movementQuery->where('branch_id', $branchId);
        }

        $paidByOrder = $movementQuery
            ->selectRaw('order_id, SUM(amount) as paid_in_period')
            ->groupBy('order_id')
            ->pluck('paid_in_period', 'order_id');

        if ($paidByOrder->isEmpty()) {
            return [
                'total_cogs' => 0.0,
                'incomplete_orders_count' => 0,
                'paid_orders_count' => 0,
            ];
        }

        $orders = Order::query()
            ->whereIn('id', $paidByOrder->keys())
            ->where('work_status', '!=', 'canceled')
            ->get(['id', 'total_amount', 'total_cost']);

        $totalCogs = 0.0;
        $incompleteCount = 0;

        foreach ($orders as $order) {
            $paidInPeriod = (float) ($paidByOrder[$order->id] ?? 0);
            if ($paidInPeriod <= 0) {
                continue;
            }

            if ($order->total_cost === null) {
                $incompleteCount++;
                continue;
            }

            $orderTotal = (float) $order->total_amount;
            $ratio = $orderTotal > 0 ? min(1.0, $paidInPeriod / $orderTotal) : 1.0;
            $totalCogs += round((float) $order->total_cost * $ratio, 2);
        }

        return [
            'total_cogs' => round($totalCogs, 2),
            'incomplete_orders_count' => $incompleteCount,
            'paid_orders_count' => $orders->count(),
        ];
    }
}

