<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DesignAsset;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveTrashTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Branch $otherBranch;
    protected User $owner;
    protected User $designer;
    protected User $otherDesigner;
    protected Order $order;
    protected DesignJob $job;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['filesystems.archive_disk' => 'public']);

        $this->branch = Branch::create([
            'name' => 'Cabang Keturen',
            'code' => 'KTR',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
        ]);

        $this->otherBranch = Branch::create([
            'name' => 'Cabang Kramat',
            'code' => 'KMT',
            'address' => 'Jl. Kramat No. 2',
            'phone' => '08129999999',
        ]);

        $this->owner = User::create([
            'name' => 'Owner Utama',
            'email' => 'owner.trash@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'owner',
            'branch_id' => $this->branch->id,
        ]);

        $this->designer = User::create([
            'name' => 'Amanda Desainer',
            'email' => 'amanda.trash@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'designer',
            'branch_id' => $this->branch->id,
        ]);

        $this->otherDesigner = User::create([
            'name' => 'Budi Cabang Lain',
            'email' => 'budi.trash@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'designer',
            'branch_id' => $this->otherBranch->id,
        ]);

        $this->order = Order::create([
            'order_number' => 'KTR-2612-901',
            'branch_id' => $this->branch->id,
            'user_id' => $this->designer->id,
            'order_type' => 'design_printing',
            'customer_name' => 'Toko Jaya',
            'customer_phone' => '081211122233',
            'total_amount' => 150000,
            'paid_amount' => 50000,
            'payment_status' => 'partial_dp',
            'work_status' => 'ready_to_print',
        ]);

        $this->job = DesignJob::create([
            'order_id' => $this->order->id,
            'designer_id' => $this->designer->id,
            'title' => 'Banner Promo Akhir Tahun',
            'dimensions' => '2x1 meter',
            'material' => 'Flexi 280',
            'print_qty' => 2,
        ]);
    }

    protected function createStoredAsset(string $fileName, string $fileType = 'final_print', int $size = 2048): DesignAsset
    {
        $path = 'designs/' . $fileName;
        Storage::disk('public')->put($path, 'file-binary-content-' . $fileName);

        return DesignAsset::create([
            'design_job_id' => $this->job->id,
            'uploaded_by' => $this->designer->id,
            'disk' => 'public',
            'file_type' => $fileType,
            'file_path' => $path,
            'file_name' => $fileName,
            'file_size' => $size,
        ]);
    }

    public function test_soft_delete_moves_asset_to_trash_disables_vendor_share_and_restore_recovers_status(): void
    {
        $asset = $this->createStoredAsset('banner_final.pdf', 'final_print');
        $shareUrl = route('vendor.share', $asset->share_token);

        // Public vendor share works before soft delete
        $this->get($shareUrl)->assertOk();

        // Designer soft-deletes asset
        $trashRes = $this->actingAs($this->designer)
            ->deleteJson(route('archive.destroy', $asset->id));

        $trashRes->assertOk()->assertJson([
            'success' => true,
            'trashed' => true,
            'status_reverted' => true,
        ]);

        $this->assertSoftDeleted('design_assets', [
            'id' => $asset->id,
            'deleted_by' => $this->designer->id,
        ]);
        Storage::disk('public')->assertExists('designs/banner_final.pdf');
        $this->assertSame('in_progress', $this->order->fresh()->work_status);

        // Public vendor share link is automatically disabled while trashed
        $this->get($shareUrl)->assertNotFound();

        // Active archive hides it; Trash tab shows it
        $this->actingAs($this->designer)
            ->get(route('archive.index'))
            ->assertOk()
            ->assertDontSee('banner_final.pdf');

        $this->actingAs($this->designer)
            ->get(route('archive.index', ['view' => 'trash']))
            ->assertOk()
            ->assertSee('banner_final.pdf')
            ->assertSee('Amanda Desainer')
            ->assertSee('Pulihkan');

        // Authorized staff can still preview trashed file before deciding
        $this->actingAs($this->designer)
            ->get(route('archive.preview', $asset->id))
            ->assertOk();

        // Designer restores asset -> clears deleted_by and promotes order back to ready_to_print
        $restoreRes = $this->actingAs($this->designer)
            ->postJson(route('archive.restore', $asset->id));

        $restoreRes->assertOk()->assertJson([
            'success' => true,
            'restored' => true,
            'status_promoted' => true,
        ]);

        $fresh = $asset->fresh();
        $this->assertNotNull($fresh);
        $this->assertNull($fresh->deleted_at);
        $this->assertNull($fresh->deleted_by);
        $this->assertSame('ready_to_print', $this->order->fresh()->work_status);

        // Public vendor share works again after restore
        $this->get($shareUrl)->assertOk();
    }

    public function test_cross_branch_staff_cannot_restore_and_non_owner_cannot_force_delete_or_empty_trash(): void
    {
        $asset = $this->createStoredAsset('brochure.pdf', 'preview_proof');
        $asset->deleted_by = $this->designer->id;
        $asset->save();
        $asset->delete();

        // Other branch designer cannot restore
        $this->actingAs($this->otherDesigner)
            ->postJson(route('archive.restore', $asset->id))
            ->assertForbidden();

        // Same branch designer CANNOT permanently delete
        $this->actingAs($this->designer)
            ->deleteJson(route('archive.force-destroy', $asset->id))
            ->assertForbidden();

        // Same branch designer CANNOT empty trash
        $this->actingAs($this->designer)
            ->deleteJson(route('archive.empty-trash'))
            ->assertForbidden();

        $this->assertSoftDeleted('design_assets', ['id' => $asset->id]);
        Storage::disk('public')->assertExists('designs/brochure.pdf');
    }

    public function test_owner_must_trash_before_force_delete_and_force_delete_removes_physical_file(): void
    {
        $asset = $this->createStoredAsset('sticker_pack.pdf', 'preview_proof');

        // Direct force delete on an active (non-trashed) asset is blocked (422)
        $this->actingAs($this->owner)
            ->deleteJson(route('archive.force-destroy', $asset->id))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('design_assets', ['id' => $asset->id, 'deleted_at' => null]);
        Storage::disk('public')->assertExists('designs/sticker_pack.pdf');

        // Step 1: Soft delete to Trash
        $this->actingAs($this->owner)
            ->deleteJson(route('archive.destroy', $asset->id))
            ->assertOk();
        Storage::disk('public')->assertExists('designs/sticker_pack.pdf');

        // Step 2: Owner permanently deletes from Trash -> DB row & physical file removed
        $this->actingAs($this->owner)
            ->deleteJson(route('archive.force-destroy', $asset->id))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'force_deleted' => true,
            ]);

        $this->assertDatabaseMissing('design_assets', ['id' => $asset->id]);
        Storage::disk('public')->assertMissing('designs/sticker_pack.pdf');
    }

    public function test_owner_can_empty_trash_without_touching_active_assets(): void
    {
        $activeAsset = $this->createStoredAsset('keep_active.pdf', 'final_print', 4096);
        $trashed1 = $this->createStoredAsset('old_draft_1.pdf', 'preview_proof', 2048);
        $trashed2 = $this->createStoredAsset('old_draft_2.pdf', 'brief_ref', 3072);

        $trashed1->delete();
        $trashed2->delete();

        $res = $this->actingAs($this->owner)
            ->deleteJson(route('archive.empty-trash'));

        $res->assertOk()->assertJson([
            'success' => true,
            'deleted_count' => 2,
            'freed_bytes' => 5120,
        ]);

        // Active asset remains untouched
        $this->assertDatabaseHas('design_assets', ['id' => $activeAsset->id, 'deleted_at' => null]);
        Storage::disk('public')->assertExists('designs/keep_active.pdf');

        // Trashed assets & their physical files are completely purged
        $this->assertDatabaseMissing('design_assets', ['id' => $trashed1->id]);
        $this->assertDatabaseMissing('design_assets', ['id' => $trashed2->id]);
        Storage::disk('public')->assertMissing('designs/old_draft_1.pdf');
        Storage::disk('public')->assertMissing('designs/old_draft_2.pdf');
    }

    public function test_restore_all_recovers_authorized_unlocked_assets_and_skips_locked_or_other_branch(): void
    {
        $this->order->update(['work_status' => 'in_progress']);
        $asset1 = $this->createStoredAsset('restore_all_1.pdf', 'final_print');
        $asset2 = $this->createStoredAsset('restore_all_2.pdf', 'preview_proof');
        $asset1->delete();
        $asset2->delete();

        // Locked order asset in same branch should be skipped
        $lockedOrder = Order::create([
            'order_number' => 'KTR-2612-902',
            'branch_id' => $this->branch->id,
            'user_id' => $this->designer->id,
            'order_type' => 'design_printing',
            'customer_name' => 'Locked Cust',
            'total_amount' => 50000,
            'paid_amount' => 50000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);
        $lockedJob = DesignJob::create([
            'order_id' => $lockedOrder->id,
            'designer_id' => $this->designer->id,
            'title' => 'Locked Job',
            'dimensions' => '1x1m',
            'material' => 'Flexi',
            'print_qty' => 1,
        ]);
        $lockedAsset = DesignAsset::create([
            'design_job_id' => $lockedJob->id,
            'uploaded_by' => $this->designer->id,
            'disk' => 'public',
            'file_type' => 'preview_proof',
            'file_path' => 'designs/locked_trashed.pdf',
            'file_name' => 'locked_trashed.pdf',
            'file_size' => 1024,
        ]);
        $lockedAsset->delete();

        // Other branch asset should not be touched by branch designer
        $otherOrder = Order::create([
            'order_number' => 'KMT-2612-903',
            'branch_id' => $this->otherBranch->id,
            'user_id' => $this->otherDesigner->id,
            'order_type' => 'design_printing',
            'customer_name' => 'Other Branch Cust',
            'total_amount' => 50000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'work_status' => 'in_progress',
        ]);
        $otherJob = DesignJob::create([
            'order_id' => $otherOrder->id,
            'designer_id' => $this->otherDesigner->id,
            'title' => 'Other Job',
            'dimensions' => '1x1m',
            'material' => 'Flexi',
            'print_qty' => 1,
        ]);
        $otherAsset = DesignAsset::create([
            'design_job_id' => $otherJob->id,
            'uploaded_by' => $this->otherDesigner->id,
            'disk' => 'public',
            'file_type' => 'final_print',
            'file_path' => 'designs/other_branch_trashed.pdf',
            'file_name' => 'other_branch_trashed.pdf',
            'file_size' => 1024,
        ]);
        $otherAsset->delete();

        $res = $this->actingAs($this->designer)
            ->postJson(route('archive.restore-all'));

        $res->assertOk()->assertJson([
            'success' => true,
            'restored_count' => 2,
            'skipped_locked_count' => 1,
            'promoted_orders_count' => 1,
        ]);

        $this->assertNull($asset1->fresh()->deleted_at);
        $this->assertNull($asset2->fresh()->deleted_at);
        $this->assertSame('ready_to_print', $this->order->fresh()->work_status);
        $this->assertSoftDeleted('design_assets', ['id' => $lockedAsset->id]);
        $this->assertSoftDeleted('design_assets', ['id' => $otherAsset->id]);
    }

    public function test_cleanup_r2_orphans_command_does_not_delete_soft_deleted_assets_in_trash(): void
    {
        $trashedAsset = $this->createStoredAsset('trashed_safe.pdf', 'preview_proof');
        $trashedAsset->delete();

        $this->artisan('storage:cleanup-orphans --force')
            ->expectsOutputToContain('No orphan files found')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('designs/trashed_safe.pdf');
    }
}
