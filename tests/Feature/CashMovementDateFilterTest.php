<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashMovementDateFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_index_renders_with_neo_datepicker_and_filters_by_date(): void
    {
        $branch = Branch::create([
            'name' => 'Cabang Keturen',
            'code' => 'KTR',
            'address' => 'Jl. Veteran No. 10',
            'is_active' => true,
        ]);

        $owner = User::create([
            'name' => 'Budi Pratama',
            'email' => 'owner@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        // Create movements on different dates
        $movementToday = CashMovement::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'category' => 'order_settlement',
            'payment_method' => 'cash',
            'amount' => 75000,
            'notes' => 'Pelunasan hari ini',
        ]);
        $movementToday->created_at = '2026-10-28 10:00:00';
        $movementToday->save();

        $movementYesterday = CashMovement::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'category' => 'order_dp',
            'payment_method' => 'cash',
            'amount' => 50000,
            'notes' => 'DP kemarin',
        ]);
        $movementYesterday->created_at = '2026-10-27 15:00:00';
        $movementYesterday->save();

        // 1. Visit without date filter -> both appear
        $response = $this->actingAs($owner)->get(route('cash.index'));
        $response->assertStatus(200);
        $response->assertSee('data-neo-datepicker-container', false);
        $response->assertSee('Pelunasan Order');
        $response->assertSee('DP Order Desain');
        $response->assertSee('Pelunasan hari ini');
        $response->assertSee('DP kemarin');
        $response->assertSee('28/10/2026');
        $response->assertSee('27/10/2026');

        // 2. Filter by 2026-10-28 -> only today appears and summary cards sync to 75,000
        $responseFiltered = $this->actingAs($owner)->get(route('cash.index', ['date' => '2026-10-28']));
        $responseFiltered->assertStatus(200);
        $responseFiltered->assertSee('data-live-sync="cash-summary-cards"', false);
        $responseFiltered->assertSee('Pelunasan Order');
        $responseFiltered->assertSee('Pelunasan hari ini');
        $responseFiltered->assertDontSee('DP kemarin');
        $responseFiltered->assertSee('28/10/2026');
        $responseFiltered->assertDontSee('27/10/2026');
        $this->assertSame(75000.0, (float) $responseFiltered->viewData('totalIn'));
        $this->assertSame(75000.0, (float) $responseFiltered->viewData('currentBalance'));
    }

    public function test_cash_summary_cards_sync_with_branch_type_category_and_payment_method_filters(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Keturen', 'code' => 'KTR', 'address' => 'Jl. 1', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Kramat', 'code' => 'KRM', 'address' => 'Jl. 2', 'is_active' => true]);

        $owner = User::create([
            'name' => 'Kusmoro',
            'email' => 'owner2@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'branch_id' => null,
            'is_active' => true,
        ]);

        CashMovement::create([
            'branch_id' => $branchA->id, 'user_id' => $owner->id,
            'type' => 'in', 'category' => 'order_settlement', 'payment_method' => 'cash', 'amount' => 100000, 'notes' => 'Cash A',
        ]);
        CashMovement::create([
            'branch_id' => $branchA->id, 'user_id' => $owner->id,
            'type' => 'out', 'category' => 'petty_cash_expense', 'payment_method' => 'cash', 'amount' => 30000, 'notes' => 'Expense A',
        ]);
        CashMovement::create([
            'branch_id' => $branchB->id, 'user_id' => $owner->id,
            'type' => 'in', 'category' => 'order_dp', 'payment_method' => 'transfer', 'amount' => 250000, 'notes' => 'Transfer B',
        ]);

        // Filter by Branch A only
        $byBranch = $this->actingAs($owner)->get(route('cash.index', ['branch_id' => $branchA->id]));
        $byBranch->assertOk();
        $this->assertSame(100000.0, (float) $byBranch->viewData('totalIn'));
        $this->assertSame(30000.0, (float) $byBranch->viewData('totalOut'));
        $this->assertSame(70000.0, (float) $byBranch->viewData('currentBalance'));
        $this->assertSame(0.0, (float) $byBranch->viewData('nonCashBalance'));

        // Filter by Type = out
        $byTypeOut = $this->actingAs($owner)->get(route('cash.index', ['type' => 'out']));
        $byTypeOut->assertOk();
        $this->assertSame(0.0, (float) $byTypeOut->viewData('totalIn'));
        $this->assertSame(30000.0, (float) $byTypeOut->viewData('totalOut'));
        $this->assertSame(-30000.0, (float) $byTypeOut->viewData('currentBalance'));
        $this->assertSame(0.0, (float) $byTypeOut->viewData('nonCashBalance'));

        // Filter by Category = order_dp
        $byCategory = $this->actingAs($owner)->get(route('cash.index', ['category' => 'order_dp']));
        $byCategory->assertOk();
        $this->assertSame(250000.0, (float) $byCategory->viewData('totalIn'));
        $this->assertSame(0.0, (float) $byCategory->viewData('totalOut'));
        $this->assertSame(0.0, (float) $byCategory->viewData('currentBalance'));
        $this->assertSame(250000.0, (float) $byCategory->viewData('nonCashBalance'));
    }
}
