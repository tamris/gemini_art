<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected User $cashierA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::create([
            'name' => 'Gemini Art - Cabang Keturen',
            'code' => 'KTR',
            'address' => 'Jl. Sultan Hasanudin, Tegal',
            'phone' => '082323232323',
        ]);

        $this->branchB = Branch::create([
            'name' => 'Gemini Art - Cabang Kramat',
            'code' => 'KRT',
            'address' => 'Jl. Raya Kramat, Tegal',
            'phone' => '085700001111',
        ]);

        $this->owner = User::create([
            'branch_id' => null,
            'name' => 'Budi Pratama (Owner)',
            'email' => 'owner@geminiart.test',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $this->cashierA = User::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Siti Kasir',
            'email' => 'kasirA@geminiart.test',
            'password' => Hash::make('password'),
            'role' => 'cashier',
        ]);
    }

    public function test_owner_can_view_consolidated_financial_report(): void
    {
        // 1. Order Revenue at Branch A
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 500000,
            'payment_method' => 'cash',
            'category' => 'order_dp',
            'notes' => 'DP Order Spanduk',
        ]);

        // 2. POS Retail Revenue at Branch B
        CashMovement::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 150000,
            'payment_method' => 'qris',
            'category' => 'retail_pos',
            'notes' => 'Penjualan ATK',
        ]);

        // 3. Operational Expense at Branch A
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'out',
            'amount' => 100000,
            'payment_method' => 'cash',
            'category' => 'petty_cash_expense',
            'notes' => 'Beli Kertas HVS & Tinta',
        ]);

        // 4. Outstanding Order with Unpaid Balance
        $order = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'ORD-KTR-202611-0001',
            'customer_name' => 'Bpk Hendra',
            'customer_phone' => '081234567890',
            'order_type' => 'design_printing',
            'total_amount' => 800000,
            'paid_amount' => 300000,
            'payment_status' => 'partial_dp',
            'work_status' => 'in_progress',
        ]);

        $response = $this->actingAs($this->owner)->get(route('reports.finance'));

        $response->assertOk();
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Total Omset Usaha');
        $response->assertSee('650.000'); // 500k + 150k
        $response->assertSee('100.000'); // Beban operasional
        $response->assertSee('550.000'); // Laba Bersih
        $response->assertSee('500.000'); // Piutang (800k - 300k)
        $response->assertSee('Performa Finansial Antar Cabang');
        $response->assertSee('Bpk Hendra');
    }

    public function test_filter_by_branch_calculates_isolated_metrics(): void
    {
        // Branch A
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 250000,
            'payment_method' => 'cash',
            'category' => 'retail_pos',
            'notes' => 'POS Branch A',
        ]);

        // Branch B
        CashMovement::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 400000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Pelunasan Branch B',
        ]);

        $response = $this->actingAs($this->owner)->get(route('reports.finance', [
            'branch_id' => $this->branchA->id,
        ]));

        $response->assertOk();
        $response->assertSee('250.000');
        $response->assertDontSee('400.000');
    }

    public function test_cashier_forbidden_from_financial_reports(): void
    {
        $response = $this->actingAs($this->cashierA)->get(route('reports.finance'));
        $response->assertForbidden();
    }

    public function test_period_filter_custom_date(): void
    {
        $oldDate = Carbon::now()->subMonths(3);

        $movement = CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 999000,
            'payment_method' => 'cash',
            'category' => 'retail_pos',
            'notes' => 'Transaksi Lama',
        ]);
        \Illuminate\Support\Facades\DB::table('cash_movements')
            ->where('id', $movement->id)
            ->update(['created_at' => $oldDate->format('Y-m-d H:i:s')]);

        // Query today only (should NOT include the 3-month-old transaction in today's revenue)
        $response = $this->actingAs($this->owner)->get(route('reports.finance', [
            'period' => 'today',
        ]));

        $response->assertOk();
        $response->assertViewHas('totalRevenue', 0.0);

        // Query custom date including oldDate
        $responseCustom = $this->actingAs($this->owner)->get(route('reports.finance', [
            'period' => 'custom',
            'date_from' => $oldDate->copy()->subDay()->format('Y-m-d'),
            'date_to' => $oldDate->copy()->addDay()->format('Y-m-d'),
        ]));

        $responseCustom->assertOk();
        $responseCustom->assertViewHas('totalRevenue', 999000.0);
        $responseCustom->assertSee('999.000');
    }

    public function test_cross_month_settlement_and_split_dp_match_cogs_proportionally(): void
    {
        $lastMonth = Carbon::now()->subMonthNoOverflow()->startOfMonth()->addDays(10);
        $thisMonth = Carbon::now()->startOfMonth()->addHours(9);

        // Order A created last month (1.000.000, HPP 600.000), settled 100% this month
        $orderA = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-PREV-001',
            'customer_name' => 'Instansi Lintas Bulan',
            'order_type' => 'design_printing',
            'total_amount' => 1000000,
            'total_cost' => 600000,
            'paid_amount' => 1000000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);
        \Illuminate\Support\Facades\DB::table('orders')
            ->where('id', $orderA->id)
            ->update(['created_at' => $lastMonth->format('Y-m-d H:i:s')]);

        $settleA = CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 1000000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Pelunasan lintas bulan',
        ]);
        \Illuminate\Support\Facades\DB::table('cash_movements')
            ->where('id', $settleA->id)
            ->update(['created_at' => $thisMonth->format('Y-m-d H:i:s')]);

        // Order B created last month (1.000.000, HPP 500.000): 40% DP last month + 60% settlement this month
        $orderB = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-PREV-002',
            'customer_name' => 'Klien Split DP',
            'order_type' => 'design_printing',
            'total_amount' => 1000000,
            'total_cost' => 500000,
            'paid_amount' => 1000000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);
        \Illuminate\Support\Facades\DB::table('orders')
            ->where('id', $orderB->id)
            ->update(['created_at' => $lastMonth->format('Y-m-d H:i:s')]);

        $dpB = CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderB->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 400000,
            'payment_method' => 'cash',
            'category' => 'order_dp',
            'notes' => 'DP 40% bulan lalu',
        ]);
        \Illuminate\Support\Facades\DB::table('cash_movements')
            ->where('id', $dpB->id)
            ->update(['created_at' => $lastMonth->format('Y-m-d H:i:s')]);

        $settleB = CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderB->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 600000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Pelunasan 60% bulan ini',
        ]);
        \Illuminate\Support\Facades\DB::table('cash_movements')
            ->where('id', $settleB->id)
            ->update(['created_at' => $thisMonth->format('Y-m-d H:i:s')]);

        // Last month report: Omset 400k, COGS = 40% of 500k = 200k, Gross/Net Profit = 200k (50%)
        $lastMonthRes = $this->actingAs($this->owner)->get(route('reports.finance', ['period' => 'last_month']));
        $lastMonthRes->assertOk();
        $lastMonthRes->assertViewHas('totalRevenue', 400000.0);
        $lastMonthRes->assertViewHas('totalCogs', 200000.0);
        $lastMonthRes->assertViewHas('netRealProfit', 200000.0);
        $lastMonthRes->assertViewHas('profitMargin', 50.0);

        // This month report: Omset 1.600k, COGS = 600k (A) + 300k (60% of B) = 900k, Net Profit = 700k (43.8%)
        $thisMonthRes = $this->actingAs($this->owner)->get(route('reports.finance', ['period' => 'this_month']));
        $thisMonthRes->assertOk();
        $thisMonthRes->assertViewHas('totalRevenue', 1600000.0);
        $thisMonthRes->assertViewHas('totalCogs', 900000.0);
        $thisMonthRes->assertViewHas('grossProfit', 700000.0);
        $thisMonthRes->assertViewHas('netRealProfit', 700000.0);
        $thisMonthRes->assertViewHas('profitMargin', 43.8);
    }

    public function test_incomplete_hpp_paid_orders_display_estimation_notice_and_link(): void
    {
        $orderNoCost = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-NOCOST-001',
            'customer_name' => 'Belum Isi Modal',
            'order_type' => 'design_printing',
            'total_amount' => 500000,
            'total_cost' => null,
            'paid_amount' => 500000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);

        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderNoCost->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 500000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Lunas tanpa input HPP',
        ]);

        $res = $this->actingAs($this->owner)->get(route('reports.finance', ['period' => 'this_month']));
        $res->assertOk();
        $res->assertViewHas('incompleteCostOrdersCount', 1);
        $res->assertSee('Estimasi');
        $res->assertSee('1 order belum isi HPP');
        $res->assertSee('Lengkapi HPP');
    }

    public function test_payment_split_excludes_initial_balance_and_branch_comparison_displays_hpp_column(): void
    {
        // Initial cash drawer balance (NOT sales revenue)
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 1000000,
            'payment_method' => 'cash',
            'category' => 'initial_balance',
            'notes' => 'Modal Kas Awal',
        ]);

        // Actual sales revenue: 100k cash + 300k transfer = 400k totalRevenue
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 100000,
            'payment_method' => 'cash',
            'category' => 'retail_pos',
            'notes' => 'POS Tunai',
        ]);

        $order = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-SPLIT-001',
            'customer_name' => 'Pelanggan Transfer',
            'order_type' => 'design_printing',
            'total_amount' => 300000,
            'total_cost' => 180000,
            'paid_amount' => 300000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);

        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $order->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 300000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Transfer Lunas',
        ]);

        $res = $this->actingAs($this->owner)->get(route('reports.finance', ['period' => 'this_month']));
        $res->assertOk();
        $res->assertViewHas('totalRevenue', 400000.0);

        $split = $res->viewData('paymentSplit');
        $this->assertSame(100000.0, $split['cash']['amount']);
        $this->assertSame(25.0, $split['cash']['percentage']);
        $this->assertSame(0.0, $split['qris']['amount']);
        $this->assertSame(300000.0, $split['transfer']['amount']);
        $this->assertSame(75.0, $split['transfer']['percentage']);
        $this->assertSame(400000.0, $split['cash']['amount'] + $split['qris']['amount'] + $split['transfer']['amount']);

        // Branch comparison table renders the HPP / Modal column & value
        $res->assertSee('HPP / Modal');
        $res->assertSee('Rp 180.000');
    }
}
