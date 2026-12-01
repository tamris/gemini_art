<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EditOrderTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected User $cashierA;
    protected User $designerA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::create([
            'name' => 'Gemini Art - Cabang Keturen',
            'code' => 'KETUREN',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '0811111111',
        ]);

        $this->branchB = Branch::create([
            'name' => 'Gemini Art - Cabang Kramat',
            'code' => 'KRAMAT',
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

        $this->designerA = User::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Desainer Keturen',
            'email' => 'desainer@geminiart.test',
            'password' => Hash::make('password'),
            'role' => 'designer',
        ]);
    }

    protected function createActiveDesignOrder(float $paidAmount = 50000): array
    {
        $order = Order::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KETUREN-2612-001',
            'customer_name' => 'FAHMI BPPD',
            'customer_phone' => '0812-0000-0001',
            'order_type' => 'design_printing',
            'total_amount' => 150000,
            'total_cost' => 60000,
            'paid_amount' => $paidAmount,
            'payment_status' => $paidAmount >= 150000 ? 'paid' : ($paidAmount > 0 ? 'partial_dp' : 'unpaid'),
            'work_status' => 'in_progress',
        ]);

        $job = DesignJob::create([
            'order_id' => $order->id,
            'title' => 'BANNER POSKO',
            'dimensions' => '2 x 1 meter (2.00 m²)',
            'material_notes' => 'Flexi China 280gr',
            'brief_notes' => 'Warna biru',
            'design_fee' => 10000,
        ]);

        $mainItem = OrderItem::create([
            'order_id' => $order->id,
            'item_name' => 'BANNER POSKO',
            'qty' => 2,
            'unit' => 'Pcs',
            'unit_price' => 50000,
            'cost_price' => 20000,
            'subtotal' => 100000,
        ]);

        $addonItem = OrderItem::create([
            'order_id' => $order->id,
            'item_name' => 'X-Banner Stand',
            'qty' => 1,
            'unit' => 'Pcs',
            'unit_price' => 50000,
            'cost_price' => 20000,
            'subtotal' => 50000,
        ]);

        if ($paidAmount > 0) {
            CashMovement::create([
                'branch_id' => $this->branchA->id,
                'order_id' => $order->id,
                'user_id' => $this->cashierA->id,
                'type' => 'in',
                'amount' => $paidAmount,
                'payment_method' => 'cash',
                'category' => 'order_dp',
                'notes' => 'DP awal',
            ]);
        }

        return [$order, $job, $mainItem, $addonItem];
    }

    public function test_cashier_can_edit_active_order_info_specs_qty_and_price_without_altering_cash_book(): void
    {
        [$order, $job, $mainItem, $addonItem] = $this->createActiveDesignOrder(50000);

        $response = $this->actingAs($this->cashierA)->put(route('orders.update', $order->id), [
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
            'title' => 'BANNER POSKO BENCANA',
            'dimensions' => '3 x 1 meter (3.00 m²)',
            'material_notes' => 'Flexi Korea 380gr + Mata Ayam',
            'brief_notes' => 'Logo BPBD kiri atas',
            'designer_id' => $this->designerA->id,
            'deadline_at' => '2026-12-05 17:00',
            'design_fee' => '25.000',
            'items' => [
                [
                    'id' => $mainItem->id,
                    'item_name' => 'SHOULD SYNC TO TITLE',
                    'qty' => 3,
                    'unit_price' => '60.000',
                ],
                [
                    'id' => $addonItem->id,
                    'item_name' => 'Roll-Up Banner Stand',
                    'qty' => 2,
                    'unit_price' => '55.000',
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $order->refresh();
        $job->refresh();
        $mainItem->refresh();
        $addonItem->refresh();

        $this->assertSame('FAHMI BPBD', $order->customer_name);
        $this->assertSame('0812-3456-7890', $order->customer_phone);
        // 3 * 60k (180k) + 2 * 55k (110k) = 290k
        $this->assertEquals(290000.0, (float) $order->total_amount);
        // Cost recalculated: 3 * 20k + 2 * 20k = 100k
        $this->assertEquals(100000.0, (float) $order->total_cost);
        // Paid amount & cash book MUST remain untouched
        $this->assertEquals(50000.0, (float) $order->paid_amount);
        $this->assertSame('partial_dp', $order->payment_status);
        $this->assertSame(1, CashMovement::count());
        $this->assertSame(50000.0, CashMovement::drawerBalance($this->branchA->id));

        // Specs & main item synced
        $this->assertSame('BANNER POSKO BENCANA', $job->title);
        $this->assertSame('BANNER POSKO BENCANA', $mainItem->item_name);
        $this->assertSame(3, $mainItem->qty);
        $this->assertEquals(180000.0, (float) $mainItem->subtotal);
        $this->assertEquals(25000.0, (float) $job->design_fee);
        $this->assertSame($this->designerA->id, $job->designer_id);

        $this->assertSame('Roll-Up Banner Stand', $addonItem->item_name);
        $this->assertSame(2, $addonItem->qty);
        $this->assertEquals(110000.0, (float) $addonItem->subtotal);
    }

    public function test_edit_order_rejects_new_total_lower_than_paid_dp_amount(): void
    {
        [$order, , $mainItem, $addonItem] = $this->createActiveDesignOrder(100000);

        $response = $this->actingAs($this->cashierA)->put(route('orders.update', $order->id), [
            'customer_name' => 'FAHMI BPBD',
            'title' => 'BANNER POSKO',
            'items' => [
                [
                    'id' => $mainItem->id,
                    'item_name' => 'BANNER POSKO',
                    'qty' => 1,
                    'unit_price' => '40.000',
                ],
                [
                    'id' => $addonItem->id,
                    'item_name' => 'X-Banner Stand',
                    'qty' => 1,
                    'unit_price' => '20.000',
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items', null, 'editOrder');

        // Database untouched
        $order->refresh();
        $this->assertEquals(150000.0, (float) $order->total_amount);
        $this->assertEquals(100000.0, (float) $order->paid_amount);
    }

    public function test_edit_order_marks_payment_status_paid_when_new_total_equals_paid_amount(): void
    {
        [$order, , $mainItem, $addonItem] = $this->createActiveDesignOrder(100000);

        $response = $this->actingAs($this->cashierA)->put(route('orders.update', $order->id), [
            'customer_name' => 'FAHMI BPBD',
            'title' => 'BANNER POSKO',
            'items' => [
                [
                    'id' => $mainItem->id,
                    'item_name' => 'BANNER POSKO',
                    'qty' => 1,
                    'unit_price' => '80.000',
                ],
                [
                    'id' => $addonItem->id,
                    'item_name' => 'X-Banner Stand',
                    'qty' => 1,
                    'unit_price' => '20.000',
                ],
            ],
        ]);

        $response->assertRedirect();
        $order->refresh();
        $this->assertEquals(100000.0, (float) $order->total_amount);
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_locked_order_blocks_cashier_and_allows_owner_customer_typo_fix_only(): void
    {
        [$order, $job, $mainItem, $addonItem] = $this->createActiveDesignOrder(150000);
        $order->update(['work_status' => 'completed', 'payment_status' => 'paid']);

        // Cashier forbidden on locked order
        $this->actingAs($this->cashierA)->put(route('orders.update', $order->id), [
            'customer_name' => 'HACKED NAME',
        ])->assertForbidden();

        // Owner can fix typo in customer_name/phone, while any tampered price/title is strictly ignored
        $this->actingAs($this->owner)->put(route('orders.update', $order->id), [
            'customer_name' => 'FAHMI BPBD (RESMI)',
            'customer_phone' => '0812-9999-8888',
            'title' => 'SHOULD BE IGNORED',
            'items' => [
                ['id' => $mainItem->id, 'item_name' => 'IGNORED', 'qty' => 99, 'unit_price' => 999999],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $order->refresh();
        $job->refresh();
        $mainItem->refresh();

        $this->assertSame('FAHMI BPBD (RESMI)', $order->customer_name);
        $this->assertSame('0812-9999-8888', $order->customer_phone);
        $this->assertSame('BANNER POSKO', $job->title);
        $this->assertEquals(150000.0, (float) $order->total_amount);
        $this->assertSame(2, $mainItem->qty);
    }

    public function test_cross_branch_cashier_cannot_edit_other_branch_order(): void
    {
        $otherBranchOrder = Order::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'order_number' => 'KRAMAT-2612-001',
            'customer_name' => 'Customer Kramat',
            'order_type' => 'design_printing',
            'total_amount' => 100000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'work_status' => 'in_progress',
        ]);

        $this->actingAs($this->cashierA)->put(route('orders.update', $otherBranchOrder->id), [
            'customer_name' => 'Tampered',
        ])->assertForbidden();
    }
}
