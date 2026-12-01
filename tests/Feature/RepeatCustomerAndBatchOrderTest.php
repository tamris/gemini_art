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

class RepeatCustomerAndBatchOrderTest extends TestCase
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
    }

    protected function makeDesignOrder(array $overrides = [], string $title = 'Banner Posko', ?string $dimensions = '3 x 1 meter (3.00 m²)'): Order
    {
        $total = $overrides['total_amount'] ?? 135000;
        $paid = $overrides['paid_amount'] ?? 0;

        $order = Order::create(array_merge([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'order_number' => 'KETUREN-2612-' . str_pad((string) rand(100, 999), 3, '0', STR_PAD_LEFT),
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
            'order_type' => 'design_printing',
            'total_amount' => $total,
            'paid_amount' => $paid,
            'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial_dp' : 'unpaid'),
            'work_status' => 'ready_to_print',
        ], $overrides));

        DesignJob::create([
            'order_id' => $order->id,
            'title' => $title,
            'dimensions' => $dimensions,
            'material_notes' => 'Flexi Korea 380gr',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_name' => $title,
            'qty' => 1,
            'unit_price' => $total,
            'subtotal' => $total,
        ]);

        return $order;
    }

    public function test_customer_search_autocomplete_respects_branch_isolation(): void
    {
        $this->makeDesignOrder([
            'branch_id' => $this->branchA->id,
            'order_number' => 'KETUREN-2611-039',
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
        ], 'BROSUR BPBD');

        $this->makeDesignOrder([
            'branch_id' => $this->branchA->id,
            'order_number' => 'KETUREN-2611-040',
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
        ], 'STICKER BPBD');

        $this->makeDesignOrder([
            'branch_id' => $this->branchB->id,
            'order_number' => 'KRAMAT-2611-001',
            'customer_name' => 'FAHMI KRAMAT',
            'customer_phone' => '0899-9999-9999',
        ], 'SPANDUK KRAMAT');

        // Cashier A only sees Branch A customers
        $cashierRes = $this->actingAs($this->cashierA)->getJson(route('orders.customers.search', ['q' => 'FAHMI']));
        $cashierRes->assertOk();
        $cashierCustomers = $cashierRes->json('customers');
        $this->assertCount(1, $cashierCustomers);
        $this->assertSame('FAHMI BPBD', $cashierCustomers[0]['customer_name']);
        $this->assertSame(2, $cashierCustomers[0]['orders_count']);

        // Owner sees customers across all branches
        $ownerRes = $this->actingAs($this->owner)->getJson(route('orders.customers.search', ['q' => 'FAHMI']));
        $ownerRes->assertOk();
        $this->assertCount(2, $ownerRes->json('customers'));
    }

    public function test_order_show_has_quick_repeat_button_and_create_design_prefills_customer(): void
    {
        $order = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2612-001',
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
        ]);

        $showRes = $this->actingAs($this->cashierA)->get(route('orders.show', $order));
        $showRes->assertOk();
        $showRes->assertSee('Order Lagi');
        $showRes->assertSee('Lihat semua order customer ini');

        $createRes = $this->actingAs($this->cashierA)->get(route('orders.create-design', [
            'customer_name' => 'FAHMI BPBD',
            'customer_phone' => '0812-3456-7890',
            'branch_id' => $this->branchB->id, // should be ignored for non-owner
        ]));
        $createRes->assertOk();
        $createRes->assertSee('value="FAHMI BPBD"', false);
        $createRes->assertSee('value="0812-3456-7890"', false);
        $createRes->assertSee('Data customer diisi otomatis dari order sebelumnya.');
    }

    public function test_consolidated_batch_invoice_renders_all_orders_and_grand_totals(): void
    {
        $o1 = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2611-039',
            'total_amount' => 980000,
            'paid_amount' => 200000,
        ], 'BROSUR BPBD', '0.4 x 0.4 m (0.16 m², Min. 1 m²)');

        $o2 = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2611-040',
            'total_amount' => 1800000,
            'paid_amount' => 0,
        ], 'STICKER BPBD');

        $o3 = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2612-001',
            'total_amount' => 135000,
            'paid_amount' => 0,
        ], 'BANNER POSKO BENCANA');

        $res = $this->actingAs($this->cashierA)->get(route('orders.batch.invoice', [
            'order_ids' => [$o1->id, $o2->id, $o3->id],
        ]));

        $res->assertOk();
        $res->assertSee('INVOICE GABUNGAN (3 ORDER)');
        $res->assertSee('FAHMI BPBD');
        $res->assertSee('KETUREN-2611-039');
        $res->assertSee('KETUREN-2611-040');
        $res->assertSee('KETUREN-2612-001');
        $res->assertSee('BROSUR BPBD');
        $res->assertSee('STICKER BPBD');
        $res->assertSee('BANNER POSKO BENCANA');
        $res->assertSee('2.915.000'); // Grand total
        $res->assertSee('200.000');   // Paid / DP
        $res->assertSee('2.715.000'); // Remaining
        $res->assertDontSee('Min. 1 m²');
    }

    public function test_batch_invoice_rejects_mixed_customers_canceled_orders_and_cross_branch(): void
    {
        $o1 = $this->makeDesignOrder(['order_number' => 'KETUREN-2612-010', 'customer_name' => 'FAHMI BPBD']);
        $o2 = $this->makeDesignOrder(['order_number' => 'KETUREN-2612-011', 'customer_name' => 'TOKO LAIN']);
        $oCanceled = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2612-012',
            'customer_name' => 'FAHMI BPBD',
            'work_status' => 'canceled',
        ]);
        $oOtherBranch = $this->makeDesignOrder([
            'branch_id' => $this->branchB->id,
            'order_number' => 'KRAMAT-2612-013',
            'customer_name' => 'FAHMI BPBD',
        ]);

        // Mixed customers -> redirect with error
        $this->actingAs($this->cashierA)
            ->get(route('orders.batch.invoice', ['order_ids' => [$o1->id, $o2->id]]))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error');

        // Canceled order -> redirect with error
        $this->actingAs($this->cashierA)
            ->get(route('orders.batch.invoice', ['order_ids' => [$o1->id, $oCanceled->id]]))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error');

        // Cross-branch cashier -> 403
        $this->actingAs($this->cashierA)
            ->get(route('orders.batch.invoice', ['order_ids' => [$o1->id, $oOtherBranch->id]]))
            ->assertForbidden();
    }

    public function test_batch_settlement_settles_all_unpaid_orders_atomically_and_respects_cash_drawer_separation(): void
    {
        $o1 = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2611-039',
            'total_amount' => 980000,
            'paid_amount' => 0,
        ], 'BROSUR BPBD');

        $o2 = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2611-040',
            'total_amount' => 1800000,
            'paid_amount' => 300000,
        ], 'STICKER BPBD');

        // Already paid order included in selection -> must be skipped safely without double charge
        $oAlreadyPaid = $this->makeDesignOrder([
            'order_number' => 'KETUREN-2611-038',
            'total_amount' => 100000,
            'paid_amount' => 100000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ], 'KARTU NAMA');

        $res = $this->actingAs($this->cashierA)->post(route('orders.batch.settle'), [
            'order_ids' => [$o1->id, $o2->id, $oAlreadyPaid->id],
            'payment_method' => 'transfer',
            'notes' => 'Transfer bendahara BPBD',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $o1->refresh();
        $o2->refresh();
        $oAlreadyPaid->refresh();

        $this->assertSame('paid', $o1->payment_status);
        $this->assertSame('completed', $o1->work_status);
        $this->assertEquals(980000.0, (float) $o1->paid_amount);

        $this->assertSame('paid', $o2->payment_status);
        $this->assertSame('completed', $o2->work_status);
        $this->assertEquals(1800000.0, (float) $o2->paid_amount);

        // Already paid order must NOT get extra cash movement
        $this->assertSame(0, CashMovement::where('order_id', $oAlreadyPaid->id)->count());
        $this->assertSame(2, CashMovement::count());

        // Transfer settlement must NOT touch physical cash drawer, MUST increase non-cash balance by 980k + 1500k = 2.48M
        $this->assertSame(0.0, CashMovement::drawerBalance($this->branchA->id));
        $this->assertSame(2480000.0, CashMovement::nonCashBalance($this->branchA->id));
    }
}
