<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FinancialReportExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;
    private User $designer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 11, 0, 0, 'Asia/Jakarta'));

        $this->branchA = Branch::create([
            'name' => 'Gemini Art - Cabang Keturen',
            'code' => 'KETUREN',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
        ]);

        $this->branchB = Branch::create([
            'name' => 'Gemini Art - Cabang Kramat',
            'code' => 'KRAMAT',
            'address' => 'Jl. Kramat No. 2',
            'phone' => '08123456780',
        ]);

        $this->owner = User::create([
            'name' => 'Kusmoro',
            'email' => 'owner@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'branch_id' => null,
            'is_active' => true,
        ]);

        $this->designer = User::create([
            'name' => 'Amanda',
            'email' => 'amanda@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'designer',
            'branch_id' => $this->branchA->id,
            'is_active' => true,
        ]);

        // Seed financial activity for December 2026
        // 1. Paid design order at Branch A (Total 200k, HPP 80k, Paid 200k via Transfer)
        $orderPaid = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'order_number' => 'KETUREN-2612-001',
            'customer_name' => 'CV Maju Jaya',
            'customer_phone' => '081234567890',
            'order_type' => 'design_printing',
            'total_amount' => 200000,
            'total_cost' => 80000,
            'paid_amount' => 200000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);
        DesignJob::create([
            'order_id' => $orderPaid->id,
            'designer_id' => $this->designer->id,
            'title' => 'Banner Launching',
        ]);
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderPaid->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 200000,
            'payment_method' => 'transfer',
            'category' => 'order_settlement',
            'notes' => 'Pelunasan Banner Launching',
        ]);

        // 2. Partial DP order at Branch B (Total 150k, Paid 50k via Cash -> Receivable 100k, HPP 60k -> proportional HPP 20k)
        $orderDp = Order::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'order_number' => 'KRAMAT-2612-001',
            'customer_name' => '=SUM(A1:A2) Formula Test',
            'customer_phone' => '085678901234',
            'order_type' => 'design_printing',
            'total_amount' => 150000,
            'total_cost' => 60000,
            'paid_amount' => 50000,
            'payment_status' => 'partial_dp',
            'work_status' => 'in_progress',
        ]);
        DesignJob::create([
            'order_id' => $orderDp->id,
            'designer_id' => $this->designer->id,
            'title' => 'Neon Box Toko',
        ]);
        CashMovement::create([
            'branch_id' => $this->branchB->id,
            'order_id' => $orderDp->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 50000,
            'payment_method' => 'cash',
            'category' => 'order_dp',
            'notes' => 'DP Neon Box',
        ]);

        // 3. Retail POS sale at Branch A (30k via QRIS, HPP 10k)
        $orderPos = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'order_number' => 'POS-KETUREN-2612-001',
            'customer_name' => 'Walk-in Customer',
            'order_type' => 'retail_pos',
            'total_amount' => 30000,
            'total_cost' => 10000,
            'paid_amount' => 30000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderPos->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 30000,
            'payment_method' => 'qris',
            'category' => 'retail_pos',
            'notes' => 'POS ATK',
        ]);

        // 4. Operational expense at Branch A (40k Cash)
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'type' => 'out',
            'amount' => 40000,
            'payment_method' => 'cash',
            'category' => 'petty_cash_expense',
            'notes' => 'Listrik & Konsumsi',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_non_owner_cannot_export_financial_report_excel(): void
    {
        $response = $this->actingAs($this->designer)
            ->get(route('reports.finance.export-excel'));

        $response->assertForbidden();
    }

    public function test_owner_can_export_consolidated_financial_report_excel_with_accurate_sheets_and_formulas(): void
    {
        // Confirm button is visible on finance report page with live-sync wrapper, clean print doc, and no signature block
        $page = $this->actingAs($this->owner)
            ->get(route('reports.finance', ['period' => 'this_month']));
        $page->assertOk();
        $page->assertSee('Unduh Excel');
        $page->assertSee('data-live-sync="finance-export-btn"', false);
        $page->assertSee('finance-print-doc', false);
        $page->assertDontSee('Dibuat & Diverifikasi Oleh');
        $page->assertDontSee('Disetujui Oleh');

        // Download consolidated Excel
        $response = $this->actingAs($this->owner)
            ->get(route('reports.finance.export-excel', ['period' => 'this_month']));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'Laporan_Keuangan_Gemini_Art_Semua_Cabang_20261201-20261231.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $binary = $response->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'ga_fin_') . '.xlsx';
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $this->assertSame(
                ['Ringkasan Laba Rugi', 'Perbandingan Cabang', 'Mutasi Kas', 'Daftar Piutang'],
                $spreadsheet->getSheetNames()
            );

            // Sheet 1: Ringkasan Laba Rugi
            $pnl = $spreadsheet->getSheetByName('Ringkasan Laba Rugi');
            $this->assertSame(250000.0, (float) $pnl->getCell('C11')->getCalculatedValue()); // Order revenue (200k + 50k)
            $this->assertSame(30000.0, (float) $pnl->getCell('C12')->getCalculatedValue());  // POS revenue (30k)
            $this->assertSame(280000.0, (float) $pnl->getCell('C13')->getCalculatedValue()); // Total Omzet = 280k
            $this->assertSame(110000.0, (float) $pnl->getCell('C15')->getCalculatedValue()); // Total HPP = 80k + 20k + 10k = 110k
            $this->assertSame(170000.0, (float) $pnl->getCell('C16')->getCalculatedValue()); // Laba Kotor = 170k
            $this->assertSame(40000.0, (float) $pnl->getCell('C21')->getCalculatedValue());  // Total OpEx = 40k
            $this->assertSame(130000.0, (float) $pnl->getCell('C22')->getCalculatedValue()); // Laba Bersih Riil = 130k
            $this->assertSame(100000.0, (float) $pnl->getCell('C29')->getCalculatedValue()); // Total Piutang = 100k

            // Sheet 4: Daftar Piutang (formula injection prevented + leading zero preserved)
            $rec = $spreadsheet->getSheetByName('Daftar Piutang');
            $this->assertSame('=SUM(A1:A2) Formula Test', $rec->getCell('E5')->getValue());
            $this->assertSame('s', $rec->getCell('E5')->getDataType());
            $this->assertSame('085678901234', $rec->getCell('F5')->getValue());
            $this->assertSame(100000.0, (float) $rec->getCell('K5')->getCalculatedValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_branch_filtered_excel_export_omits_branch_comparison_sheet_and_scopes_totals(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('reports.finance.export-excel', [
                'period' => 'this_month',
                'branch_id' => $this->branchA->id,
            ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'Laporan_Keuangan_Gemini_Art_keturen_20261201-20261231.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $binary = $response->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'ga_fin_branch_') . '.xlsx';
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $this->assertSame(
                ['Ringkasan Laba Rugi', 'Mutasi Kas', 'Daftar Piutang'],
                $spreadsheet->getSheetNames()
            );

            $pnl = $spreadsheet->getSheetByName('Ringkasan Laba Rugi');
            // Branch A only: Omzet 230k (200k + 30k), HPP 90k (80k + 10k), OpEx 40k -> Laba Bersih 100k
            $this->assertSame(230000.0, (float) $pnl->getCell('C13')->getCalculatedValue());
            $this->assertSame(90000.0, (float) $pnl->getCell('C15')->getCalculatedValue());
            $this->assertSame(100000.0, (float) $pnl->getCell('C22')->getCalculatedValue());
            $this->assertSame(0.0, (float) $pnl->getCell('C29')->getCalculatedValue());
        } finally {
            @unlink($tmpFile);
        }
    }
}
