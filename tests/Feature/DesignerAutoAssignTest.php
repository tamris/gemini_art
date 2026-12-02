<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignerAutoAssignTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $owner;
    private User $designer;
    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Gemini Art - Cabang Keturen',
            'code' => 'KETUREN',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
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
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);

        $this->cashier = User::create([
            'name' => 'Farah',
            'email' => 'farah@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'cashier',
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
    }

    public function test_non_owner_sees_locked_designer_field_and_auto_assigns_self(): void
    {
        // Non-owner create form disables dropdown and locks to current user
        $createPage = $this->actingAs($this->designer)->get(route('orders.create-design'));
        $createPage->assertOk();
        $createPage->assertSee('Desainer Pelaksana');
        $createPage->assertSee('Amanda (KETUREN)');
        $createPage->assertDontSee('Antrean Umum Cabang (Draft)');

        $response = $this->actingAs($this->designer)->post(route('orders.store-design'), [
            'customer_name' => 'Pak Ricky',
            'title' => 'ID CARD BOSP',
            'designer_id' => null,
            'total_amount' => 20000,
            'paid_amount' => 0,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();

        $order = Order::where('customer_name', 'Pak Ricky')->firstOrFail();
        $this->assertSame($this->designer->id, $order->designJob->designer_id);

        // Workdesk should show Amanda as designer and NOT render claim form for Amanda
        $workdesk = $this->actingAs($this->designer)->get(route('workdesk.index'));
        $workdesk->assertOk();
        $workdesk->assertSee('ID CARD BOSP');
        $workdesk->assertSee('Amanda');
        $workdesk->assertDontSee(route('workdesk.claim', $order->designJob->id));

        // Order detail should show "Cabang & Desainer" with Amanda
        $show = $this->actingAs($this->designer)->get(route('orders.show', $order->id));
        $show->assertOk();
        $show->assertSee('Cabang &amp; Desainer', false);
        $show->assertSee('Desainer: Amanda');
    }

    public function test_owner_keeps_designer_dropdown_and_can_leave_order_unassigned(): void
    {
        $createPage = $this->actingAs($this->owner)->get(route('orders.create-design'));
        $createPage->assertOk();
        $createPage->assertSee('Tugaskan ke Desainer');
        $createPage->assertSee('Antrean Umum Cabang (Draft)');

        $response = $this->actingAs($this->owner)->post(route('orders.store-design'), [
            'branch_id' => $this->branch->id,
            'customer_name' => 'Toko Maju',
            'title' => 'Banner Promo',
            'total_amount' => 50000,
            'paid_amount' => 25000,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();

        $order = Order::where('customer_name', 'Toko Maju')->firstOrFail();
        $this->assertNull($order->designJob->designer_id);

        $workdesk = $this->actingAs($this->designer)->get(route('workdesk.index'));
        $workdesk->assertOk();
        $workdesk->assertSee('Belum Ditugaskan');
        $workdesk->assertSee(route('workdesk.claim', $order->designJob->id));
    }

    public function test_designer_uploading_asset_on_unassigned_job_auto_assigns_self(): void
    {
        Storage::fake('public');

        $order = Order::create([
            'branch_id' => $this->branch->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'KETUREN-2612-001',
            'customer_name' => 'CV Sinar',
            'order_type' => 'design_printing',
            'total_amount' => 75000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'work_status' => 'in_progress',
        ]);

        $job = DesignJob::create([
            'order_id' => $order->id,
            'designer_id' => null,
            'title' => 'Spanduk CV Sinar',
        ]);

        $upload = $this->actingAs($this->designer)->post(route('workdesk.upload', $job->id), [
            'file' => UploadedFile::fake()->create('final.pdf', 120, 'application/pdf'),
            'file_type' => 'final_print',
        ]);

        $upload->assertRedirect();
        $this->assertSame($this->designer->id, $job->fresh()->designer_id);
    }
}
