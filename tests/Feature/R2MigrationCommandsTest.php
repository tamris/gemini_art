<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DesignAsset;
use App\Models\DesignJob;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class R2MigrationCommandsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private DesignJob $job;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create([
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

        $order = Order::create([
            'branch_id' => $branch->id,
            'user_id' => $this->owner->id,
            'order_number' => 'KETUREN-2612-001',
            'customer_name' => 'Pak Budi',
            'order_type' => 'design_printing',
            'total_amount' => 100000,
            'paid_amount' => 100000,
            'payment_status' => 'paid',
            'work_status' => 'completed',
        ]);

        $this->job = DesignJob::create([
            'order_id' => $order->id,
            'designer_id' => $this->owner->id,
            'title' => 'Banner Toko',
        ]);
    }

    private function configureFakeR2(): void
    {
        Storage::fake('public');
        Storage::fake('r2');

        config([
            'filesystems.disks.r2.key' => 'test-key',
            'filesystems.disks.r2.secret' => 'test-secret',
            'filesystems.disks.r2.bucket' => 'gemini-art-test',
            'filesystems.disks.r2.endpoint' => 'https://example.r2.cloudflarestorage.com',
            'filesystems.disks.r2.region' => 'auto',
        ]);
    }

    public function test_r2_test_command_fails_when_config_missing_and_passes_when_configured(): void
    {
        config([
            'filesystems.disks.r2.key' => '',
            'filesystems.disks.r2.secret' => '',
            'filesystems.disks.r2.bucket' => '',
            'filesystems.disks.r2.endpoint' => '',
        ]);

        $this->artisan('r2:test')->assertFailed();

        $this->configureFakeR2();

        $this->artisan('r2:test')
            ->expectsOutputToContain('BERHASIL 100%')
            ->assertSuccessful();

        // Probe file must be cleaned up after test
        $this->assertEmpty(Storage::disk('r2')->allFiles());
    }

    public function test_migrate_local_dry_run_makes_no_changes_and_safe_two_step_migration_works(): void
    {
        $this->configureFakeR2();

        $activeContent = 'ACTIVE-CDR-BINARY-PAYLOAD-12345';
        $trashedContent = 'TRASHED-PDF-PAYLOAD-987654321';

        Storage::disk('public')->put('designs/2026/12/banner-active.pdf', $activeContent);
        Storage::disk('public')->put('designs/2026/12/banner-trash.pdf', $trashedContent);

        $activeAsset = DesignAsset::create([
            'design_job_id' => $this->job->id,
            'uploaded_by' => $this->owner->id,
            'file_type' => 'print_ready',
            'file_path' => 'designs/2026/12/banner-active.pdf',
            'disk' => 'public',
            'file_name' => 'banner-active.pdf',
            'file_size' => strlen($activeContent),
        ]);

        $trashedAsset = DesignAsset::create([
            'design_job_id' => $this->job->id,
            'uploaded_by' => $this->owner->id,
            'file_type' => 'mockup',
            'file_path' => 'designs/2026/12/banner-trash.pdf',
            'disk' => 'public',
            'file_name' => 'banner-trash.pdf',
            'file_size' => strlen($trashedContent),
        ]);
        $trashedAsset->delete(); // Soft-delete into Trash

        // 1. Dry run: nothing uploaded, DB stays 'public', local files untouched
        $this->artisan('r2:migrate-local --dry-run')->assertSuccessful();
        $this->assertFalse(Storage::disk('r2')->exists('designs/2026/12/banner-active.pdf'));
        $this->assertSame('public', $activeAsset->fresh()->disk);
        $this->assertSame('public', DesignAsset::withTrashed()->find($trashedAsset->id)->disk);

        // 2. Step 1 (Safe Migrate without --delete-local): uploads both active & trashed, updates DB, keeps local backup
        $this->artisan('r2:migrate-local --force')->assertSuccessful();

        $this->assertTrue(Storage::disk('r2')->exists('designs/2026/12/banner-active.pdf'));
        $this->assertTrue(Storage::disk('r2')->exists('designs/2026/12/banner-trash.pdf'));
        $this->assertSame($activeContent, Storage::disk('r2')->get('designs/2026/12/banner-active.pdf'));
        $this->assertSame($trashedContent, Storage::disk('r2')->get('designs/2026/12/banner-trash.pdf'));
        $this->assertSame('r2', $activeAsset->fresh()->disk);
        $this->assertSame('r2', DesignAsset::withTrashed()->find($trashedAsset->id)->disk);
        // Local backup still preserved
        $this->assertTrue(Storage::disk('public')->exists('designs/2026/12/banner-active.pdf'));
        $this->assertTrue(Storage::disk('public')->exists('designs/2026/12/banner-trash.pdf'));

        // 3. Step 2 (Cleanup local copies after verifying R2): deletes verified local copies cleanly
        $this->artisan('r2:migrate-local --delete-local --force')->assertSuccessful();

        $this->assertFalse(Storage::disk('public')->exists('designs/2026/12/banner-active.pdf'));
        $this->assertFalse(Storage::disk('public')->exists('designs/2026/12/banner-trash.pdf'));
        // R2 files remain intact
        $this->assertTrue(Storage::disk('r2')->exists('designs/2026/12/banner-active.pdf'));
        $this->assertTrue(Storage::disk('r2')->exists('designs/2026/12/banner-trash.pdf'));
    }

    public function test_delete_local_refuses_to_remove_local_copy_if_r2_file_is_missing_or_mismatched(): void
    {
        $this->configureFakeR2();

        Storage::disk('public')->put('designs/2026/12/precious.cdr', 'FULL-CONTENT-1234567890');
        // Put a corrupted/truncated copy on R2 with different size
        Storage::disk('r2')->put('designs/2026/12/precious.cdr', 'SHORT');

        DesignAsset::create([
            'design_job_id' => $this->job->id,
            'uploaded_by' => $this->owner->id,
            'file_type' => 'source_file',
            'file_path' => 'designs/2026/12/precious.cdr',
            'disk' => 'r2',
            'file_name' => 'precious.cdr',
            'file_size' => 23,
        ]);

        $this->artisan('r2:migrate-local --delete-local --force')->assertSuccessful();

        // Safety guard MUST keep local copy because R2 size didn't match!
        $this->assertTrue(Storage::disk('public')->exists('designs/2026/12/precious.cdr'));
    }
}
