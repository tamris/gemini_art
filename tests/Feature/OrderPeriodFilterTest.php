<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPeriodFilterTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;
    private User $designerA;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));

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

        $this->designerA = User::create([
            'name' => 'Amanda',
            'email' => 'amanda@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'designer',
            'branch_id' => $this->branchA->id,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createOrderAt(
        Branch $branch,
        string $orderNumber,
        string $customerName,
        Carbon $createdAt,
        string $orderType = 'design_printing',
        string $workStatus = 'in_progress'
    ): Order {
        $order = Order::create([
            'branch_id' => $branch->id,
            'user_id' => $this->owner->id,
            'order_number' => $orderNumber,
            'customer_name' => $customerName,
            'order_type' => $orderType,
            'total_amount' => 50000,
            'paid_amount' => 50000,
            'payment_status' => 'paid',
            'work_status' => $workStatus,
        ]);

        $order->forceFill([
            'created_at' => $createdAt->copy()->timezone(config('app.timezone')),
            'updated_at' => $createdAt->copy()->timezone(config('app.timezone')),
        ])->saveQuietly();

        if ($orderType === 'design_printing') {
            DesignJob::create([
                'order_id' => $order->id,
                'designer_id' => $this->designerA->id,
                'title' => 'Banner ' . $customerName,
            ]);
        }

        return $order;
    }

    public function test_this_month_and_last_month_filters_and_summary_separate_valid_design_canceled_and_pos(): void
    {
        // December 2026 (This Month): 2 valid design, 1 canceled design, 1 POS
        $this->createOrderAt($this->branchA, 'KTR-2612-001', 'Desember Valid 1', Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchB, 'KRM-2612-002', 'Desember Valid 2', Carbon::create(2026, 12, 2, 11, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-2612-003', 'Desember Batal', Carbon::create(2026, 12, 5, 11, 0, 0, 'Asia/Jakarta'), 'design_printing', 'canceled');
        $this->createOrderAt($this->branchA, 'KTR-2612-004', 'Desember POS', Carbon::create(2026, 12, 8, 11, 0, 0, 'Asia/Jakarta'), 'retail_pos', 'completed');

        // November 2026 (Last Month): 3 valid design, 0 canceled, 1 POS
        $this->createOrderAt($this->branchA, 'KTR-2611-001', 'November Valid 1', Carbon::create(2026, 11, 1, 9, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-2611-002', 'November Valid 2', Carbon::create(2026, 11, 15, 9, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchB, 'KRM-2611-003', 'November Valid 3', Carbon::create(2026, 11, 30, 21, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-2611-004', 'November POS', Carbon::create(2026, 11, 20, 12, 0, 0, 'Asia/Jakarta'), 'retail_pos', 'completed');

        // 1. This Month (4 orders total, sidebar badge syncs to 4 instead of all 8)
        $thisMonth = $this->actingAs($this->owner)->get(route('orders.index', ['period' => 'this_month']));
        $thisMonth->assertOk();
        $thisMonth->assertSee('Desember Valid 1');
        $thisMonth->assertSee('Desember Valid 2');
        $thisMonth->assertDontSee('November Valid 1');
        $this->assertSame(4, $thisMonth->viewData('orders')->total());
        $thisMonth->assertSee('data-live-sync="sidebar-orders-count"', false);
        $this->assertMatchesRegularExpression('/data-live-sync="sidebar-orders-count"[^>]*>\s*4\s*</', $thisMonth->getContent());

        // 2. Last Month (4 orders total)
        $lastMonth = $this->actingAs($this->owner)->get(route('orders.index', ['period' => 'last_month']));
        $lastMonth->assertOk();
        $lastMonth->assertSee('November Valid 1');
        $lastMonth->assertSee('November Valid 3');
        $lastMonth->assertDontSee('Desember Valid 1');
        $this->assertSame(4, $lastMonth->viewData('orders')->total());
        $this->assertMatchesRegularExpression('/data-live-sync="sidebar-orders-count"[^>]*>\s*4\s*</', $lastMonth->getContent());

        // 3. Non-owner (Branch A only) on Last Month: sees 2 valid design + 1 POS = 3 orders (excludes Branch B)
        $branchALastMonth = $this->actingAs($this->designerA)->get(route('orders.index', ['period' => 'last_month']));
        $branchALastMonth->assertOk();
        $branchALastMonth->assertSee('November Valid 1');
        $branchALastMonth->assertDontSee('November Valid 3');
        $this->assertSame(3, $branchALastMonth->viewData('orders')->total());
        $this->assertMatchesRegularExpression('/data-live-sync="sidebar-orders-count"[^>]*>\s*3\s*</', $branchALastMonth->getContent());
    }

    public function test_last_week_this_week_today_and_custom_date_filters_work_accurately(): void
    {
        // Now is Thursday, 10 Dec 2026 (This week: Mon 7 Dec – Sun 13 Dec; Last week: Mon 30 Nov – Sun 6 Dec)
        $this->createOrderAt($this->branchA, 'KTR-TODAY', 'Order Hari Ini', Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-WEEK', 'Order Minggu Ini', Carbon::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-LASTW', 'Order Minggu Lalu', Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));
        $this->createOrderAt($this->branchA, 'KTR-OLD', 'Order Oktober', Carbon::create(2026, 10, 15, 9, 0, 0, 'Asia/Jakarta'));

        // Today
        $today = $this->actingAs($this->owner)->get(route('orders.index', ['period' => 'today']));
        $today->assertOk()->assertSee('Order Hari Ini')->assertDontSee('Order Minggu Ini');
        $this->assertSame(1, $today->viewData('orders')->total());

        // This Week
        $thisWeek = $this->actingAs($this->owner)->get(route('orders.index', ['period' => 'this_week']));
        $thisWeek->assertOk()->assertSee('Order Hari Ini')->assertSee('Order Minggu Ini')->assertDontSee('Order Minggu Lalu');
        $this->assertSame(2, $thisWeek->viewData('orders')->total());

        // Last Week
        $lastWeek = $this->actingAs($this->owner)->get(route('orders.index', ['period' => 'last_week']));
        $lastWeek->assertOk()->assertSee('Order Minggu Lalu')->assertDontSee('Order Minggu Ini')->assertDontSee('Order Oktober');
        $this->assertSame(1, $lastWeek->viewData('orders')->total());

        // Custom Date Range (even with swapped date_from > date_to)
        $custom = $this->actingAs($this->owner)->get(route('orders.index', [
            'period' => 'custom',
            'date_from' => '2026-10-31',
            'date_to' => '2026-10-01',
        ]));
        $custom->assertOk()->assertSee('Order Oktober')->assertDontSee('Order Hari Ini');
        $this->assertSame(1, $custom->viewData('orders')->total());
    }
}
