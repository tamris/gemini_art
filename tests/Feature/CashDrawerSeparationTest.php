<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CashDrawerSeparationTest extends TestCase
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
            'address' => 'Jl. Keturen No. 1',
            'phone' => '0811111111',
        ]);

        $this->branchB = Branch::create([
            'name' => 'Gemini Art - Cabang Kramat',
            'code' => 'KRT',
            'address' => 'Jl. Kramat No. 2',
            'phone' => '0822222222',
        ]);

        $this->owner = User::create([
            'branch_id' => null,
            'name' => 'Owner Utama',
            'email' => 'owner@geminiart.test',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $this->cashierA = User::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Kasir Keturen',
            'email' => 'kasir@geminiart.test',
            'password' => Hash::make('password'),
            'role' => 'cashier',
        ]);
    }

    public function test_qris_and_transfer_settlement_do_not_increase_physical_cash_drawer_balance(): void
    {
        // 1. Order with Cash DP Rp 100.000, remaining Rp 250.000
        $orderQris = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-2612-001',
            'customer_name' => 'Customer QRIS',
            'order_type' => 'design_printing',
            'total_amount' => 350000,
            'paid_amount' => 100000,
            'payment_status' => 'partial_dp',
            'work_status' => 'ready_to_print',
        ]);

        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'order_id' => $orderQris->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 100000,
            'payment_method' => 'cash',
            'category' => 'order_dp',
            'notes' => 'DP Tunai',
        ]);

        // 2. Second order unpaid Rp 400.000 settled via Transfer Bank
        $orderTransfer = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KTR-2612-002',
            'customer_name' => 'Customer Transfer',
            'order_type' => 'design_printing',
            'total_amount' => 400000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'work_status' => 'ready_to_print',
        ]);

        // Settle order 1 via QRIS (Rp 250.000)
        $this->actingAs($this->cashierA)
            ->post(route('orders.settle', $orderQris->id), [
                'payment_method' => 'qris',
                'notes' => 'Pelunasan QRIS',
            ])
            ->assertRedirect();

        // Settle order 2 via Transfer Bank (Rp 400.000)
        $this->actingAs($this->cashierA)
            ->post(route('orders.settle', $orderTransfer->id), [
                'payment_method' => 'transfer',
                'notes' => 'Pelunasan Transfer',
            ])
            ->assertRedirect();

        // Physical drawer MUST remain Rp 100.000 (cash DP only)
        $this->assertSame(100000.0, $this->branchA->activeCashBalance());
        $this->assertSame(100000.0, CashMovement::drawerBalance($this->branchA->id));
        $this->assertSame(100000.0, CashMovement::drawerBalance());

        // Non-cash balance MUST be Rp 650.000 (250k QRIS + 400k Transfer)
        $this->assertSame(650000.0, $this->branchA->activeNonCashBalance());
        $this->assertSame(650000.0, CashMovement::nonCashBalance($this->branchA->id));

        // Verify /cash page shows separated drawer vs non-cash totals
        $cashPage = $this->actingAs($this->cashierA)->get(route('cash.index'));
        $cashPage->assertOk();
        $cashPage->assertViewHas('currentBalance', 100000.0);
        $cashPage->assertViewHas('nonCashBalance', 650000.0);
        $cashPage->assertViewHas('totalIn', 750000.0);
        $cashPage->assertViewHas('totalOut', 0.0);
        $cashPage->assertSee('Saldo Non-Tunai (Bank/QRIS)');

        // Verify Cashier dashboard: Fisik Laci = 100k, Omset Hari Ini = 750k (all channels)
        $cashierDash = $this->actingAs($this->cashierA)->get(route('dashboard'));
        $cashierDash->assertOk();
        $cashierDash->assertViewHas('cashBalance', 100000.0);
        $cashierDash->assertViewHas('todayTurnover', 750000.0);

        // Verify Owner dashboard: Saldo Kas Aktif = 100k, Omset Hari Ini = 750k
        $ownerDash = $this->actingAs($this->owner)->get(route('dashboard'));
        $ownerDash->assertOk();
        $ownerDash->assertViewHas('totalCashBalance', 100000.0);
        $ownerDash->assertViewHas('totalTurnoverToday', 750000.0);
    }

    public function test_non_cash_outflow_reduces_non_cash_balance_without_touching_physical_drawer(): void
    {
        // Branch A: Cash in 200k, Cash out 30k -> Fisik Laci = 170k
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 200000,
            'payment_method' => 'cash',
            'category' => 'retail_pos',
            'notes' => 'POS Tunai',
        ]);
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'out',
            'amount' => 30000,
            'payment_method' => 'cash',
            'category' => 'petty_cash_expense',
            'notes' => 'Beli lakban',
        ]);

        // Branch A: Transfer in 500k, Transfer refund out 100k -> Non-Tunai = 400k
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'in',
            'amount' => 500000,
            'payment_method' => 'transfer',
            'category' => 'order_dp',
            'notes' => 'DP Transfer',
        ]);
        CashMovement::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'type' => 'out',
            'amount' => 100000,
            'payment_method' => 'transfer',
            'category' => 'order_refund',
            'notes' => 'Refund via Transfer',
        ]);

        // Branch B: QRIS in 300k -> Fisik Laci Branch B = 0, Non-Tunai Branch B = 300k
        CashMovement::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'type' => 'in',
            'amount' => 300000,
            'payment_method' => 'qris',
            'category' => 'retail_pos',
            'notes' => 'POS QRIS Cabang B',
        ]);

        $this->assertSame(170000.0, $this->branchA->activeCashBalance());
        $this->assertSame(400000.0, $this->branchA->activeNonCashBalance());
        $this->assertSame(0.0, $this->branchB->activeCashBalance());
        $this->assertSame(300000.0, $this->branchB->activeNonCashBalance());

        // Consolidated across all branches
        $this->assertSame(170000.0, CashMovement::drawerBalance());
        $this->assertSame(700000.0, CashMovement::nonCashBalance());

        // Owner filtering /cash by Branch B sees 0 Fisik Laci & 300k Non-Tunai
        $filteredCash = $this->actingAs($this->owner)->get(route('cash.index', [
            'branch_id' => $this->branchB->id,
        ]));
        $filteredCash->assertOk();
        $filteredCash->assertViewHas('currentBalance', 0.0);
        $filteredCash->assertViewHas('nonCashBalance', 300000.0);
    }
}
