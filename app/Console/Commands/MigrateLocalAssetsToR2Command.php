<?php

namespace App\Console\Commands;

use App\Models\DesignAsset;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateLocalAssetsToR2Command extends Command
{
    protected $signature = 'r2:migrate-local
        {--dry-run : Simulasi saja tanpa upload, ubah database, atau hapus file lokal}
        {--delete-local : Hapus file fisik di hosting lokal setelah 100% terverifikasi aman di R2}
        {--limit=0 : Batasi jumlah asset yang diproses dalam satu kali jalan (0 = semua)}
        {--force : Lewati konfirmasi interaktif}';

    protected $description = 'Pindahkan semua file DesignAsset dari storage lokal (public) ke Cloudflare R2 secara aman dengan verifikasi ukuran';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $deleteLocal = (bool) $this->option('delete-local');
        $limit = max(0, (int) $this->option('limit'));
        $force = (bool) $this->option('force');

        $r2Config = config('filesystems.disks.r2', []);
        $missingEnv = [];
        foreach (['key' => 'CLOUDFLARE_R2_ACCESS_KEY_ID', 'secret' => 'CLOUDFLARE_R2_SECRET_ACCESS_KEY', 'bucket' => 'CLOUDFLARE_R2_BUCKET', 'endpoint' => 'CLOUDFLARE_R2_ENDPOINT'] as $cfgKey => $envName) {
            if (empty($r2Config[$cfgKey])) {
                $missingEnv[] = $envName;
            }
        }

        if (!empty($missingEnv)) {
            $this->error('Konfigurasi Cloudflare R2 belum lengkap di .env: ' . implode(', ', $missingEnv));
            $this->comment('Lengkapi konfigurasi R2 di .env lalu uji dulu dengan: php artisan r2:test');

            return Command::FAILURE;
        }

        // Enable exceptions on real S3/R2 runs so failures are explicit and never silent
        if (!app()->runningUnitTests()) {
            Storage::purge('r2');
            config(['filesystems.disks.r2.throw' => true]);
        }

        $localDisk = Storage::disk('public');
        $r2Disk = Storage::disk('r2');

        // Query all assets still pointing to local/public (including soft-deleted assets in Trash!)
        $pendingQuery = DesignAsset::withTrashed()
            ->where(function ($q) {
                $q->whereNull('disk')
                    ->orWhere('disk', '')
                    ->orWhere('disk', 'public');
            })
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '');

        $pendingTotal = (clone $pendingQuery)->count();

        // Also check already-migrated assets that might still have leftover local copies when --delete-local is used
        $alreadyR2Query = DesignAsset::withTrashed()
            ->where('disk', 'r2')
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '');

        $alreadyR2Total = (clone $alreadyR2Query)->count();

        $this->info('=== Migrasi File Desain Lokal (Hosting) → Cloudflare R2 ===');
        $this->line('Bucket Tujuan       : ' . $r2Config['bucket']);
        $this->line('Mode                : ' . ($dryRun ? 'DRY-RUN (Simulasi, tanpa perubahan)' : ($deleteLocal ? 'MIGRASI + HAPUS FILE LOKAL TERVERIFIKASI' : 'MIGRASI AMAN (File lokal tetap disimpan sebagai backup)')));
        $this->line('Asset disk lokal    : ' . number_format($pendingTotal, 0, ',', '.') . ' file (termasuk Trash)');
        if ($deleteLocal) {
            $this->line('Asset sudah di R2   : ' . number_format($alreadyR2Total, 0, ',', '.') . ' file (akan dicek sisa file lokalnya)');
        }
        $this->newLine();

        if ($pendingTotal === 0 && !$deleteLocal) {
            $this->info('✓ Tidak ada lagi DesignAsset yang berstatus disk lokal. Semua sudah mengarah ke R2!');
            $this->comment('Jika kamu ingin membersihkan sisa file fisik lokal yang sudah terverifikasi di R2, jalankan: php artisan r2:migrate-local --delete-local');

            return Command::SUCCESS;
        }

        if (!$dryRun && !$force) {
            $confirmMsg = $deleteLocal
                ? 'Lanjutkan migrasi ke R2 DAN hapus file fisik lokal setelah 100% terverifikasi di R2?'
                : 'Lanjutkan upload file lokal ke R2 dan update database ke disk=r2 (file lokal tetap aman sebagai backup)?';

            if (!$this->confirm($confirmMsg, true)) {
                $this->comment('Migrasi dibatalkan.');

                return Command::SUCCESS;
            }
        }

        $stats = [
            'uploaded' => 0,
            'synced_existing' => 0,
            'local_deleted' => 0,
            'missing_both' => 0,
            'failed' => 0,
            'bytes_migrated' => 0,
            'bytes_freed' => 0,
        ];

        $processed = 0;

        // 1. Migrate assets whose DB disk is still public/null
        if ($pendingTotal > 0) {
            $pendingQuery->chunkById(50, function ($assets) use (
                $localDisk,
                $r2Disk,
                $dryRun,
                $deleteLocal,
                $limit,
                &$processed,
                &$stats
            ) {
                foreach ($assets as $asset) {
                    if ($limit > 0 && $processed >= $limit) {
                        return false;
                    }
                    $processed++;

                    $path = $asset->file_path;
                    $existsLocal = $localDisk->exists($path);

                    try {
                        if ($existsLocal) {
                            $localSize = (int) $localDisk->size($path);

                            if ($dryRun) {
                                $this->line("  [DRY-RUN] Akan upload #{$asset->id}: {$path} (" . $this->formatBytes($localSize) . ')');
                                $stats['uploaded']++;
                                $stats['bytes_migrated'] += $localSize;
                                continue;
                            }

                            // Check if already uploaded to R2 with exact same size (idempotent resume)
                            $alreadyValidOnR2 = false;
                            if ($r2Disk->exists($path)) {
                                $r2ExistingSize = (int) $r2Disk->size($path);
                                if ($r2ExistingSize === $localSize) {
                                    $alreadyValidOnR2 = true;
                                }
                            }

                            if (!$alreadyValidOnR2) {
                                $stream = $localDisk->readStream($path);
                                if ($stream === false) {
                                    throw new \RuntimeException("Gagal membuka stream baca lokal: {$path}");
                                }

                                try {
                                    $written = $r2Disk->writeStream($path, $stream);
                                    if ($written === false) {
                                        throw new \RuntimeException("writeStream ke R2 mengembalikan false untuk {$path}");
                                    }
                                } finally {
                                    if (is_resource($stream)) {
                                        fclose($stream);
                                    }
                                }

                                // Post-upload verification: must exist on R2 AND match exact byte size
                                if (!$r2Disk->exists($path)) {
                                    throw new \RuntimeException("Verifikasi gagal: {$path} tidak ditemukan di R2 setelah upload.");
                                }
                                $r2Size = (int) $r2Disk->size($path);
                                if ($r2Size !== $localSize) {
                                    throw new \RuntimeException("Verifikasi gagal: ukuran R2 ({$r2Size} B) != ukuran lokal ({$localSize} B) untuk {$path}.");
                                }

                                $stats['uploaded']++;
                                $stats['bytes_migrated'] += $localSize;
                                $this->line("  [OK] Upload & terverifikasi #{$asset->id}: {$path} (" . $this->formatBytes($localSize) . ')');
                            } else {
                                $stats['synced_existing']++;
                                $this->line("  [SYNC] Sudah ada di R2 (ukuran cocok) #{$asset->id}: {$path}");
                            }

                            // Update DB pointer atomically per file
                            $asset->forceFill(['disk' => 'r2'])->saveQuietly();

                            if ($deleteLocal) {
                                $localDisk->delete($path);
                                $stats['local_deleted']++;
                                $stats['bytes_freed'] += $localSize;
                            }
                        } else {
                            // File not found locally; check if it already lives on R2
                            if (!$dryRun && $r2Disk->exists($path)) {
                                $asset->forceFill(['disk' => 'r2'])->saveQuietly();
                                $stats['synced_existing']++;
                                $this->line("  [SYNC] File sudah ada di R2 (tidak ada di lokal) #{$asset->id}: {$path}");
                            } else {
                                $stats['missing_both']++;
                                $this->warn("  [SKIP] File tidak ditemukan di lokal maupun R2 #{$asset->id}: {$path}");
                            }
                        }
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        $this->error("  [GAGAL] Asset #{$asset->id} ({$path}): " . $e->getMessage());
                    }
                }
            });
        }

        // 2. If --delete-local is enabled, also clean up leftover local copies for assets already marked disk='r2'
        if ($deleteLocal && $alreadyR2Total > 0) {
            $this->newLine();
            $this->info('Memeriksa sisa file fisik lokal untuk asset yang sudah berstatus disk=r2...');

            $alreadyR2Query->chunkById(50, function ($assets) use ($localDisk, $r2Disk, $dryRun, &$stats) {
                foreach ($assets as $asset) {
                    $path = $asset->file_path;
                    if (!$localDisk->exists($path)) {
                        continue;
                    }

                    try {
                        $localSize = (int) $localDisk->size($path);
                        if (!$r2Disk->exists($path)) {
                            $this->warn("  [AMAN] Tidak dihapus (belum ada di R2) #{$asset->id}: {$path}");
                            continue;
                        }

                        $r2Size = (int) $r2Disk->size($path);
                        if ($r2Size !== $localSize) {
                            $this->warn("  [AMAN] Tidak dihapus (ukuran R2 {$r2Size} B != lokal {$localSize} B) #{$asset->id}: {$path}");
                            continue;
                        }

                        if ($dryRun) {
                            $this->line("  [DRY-RUN] Akan hapus sisa lokal #{$asset->id}: {$path} (" . $this->formatBytes($localSize) . ')');
                            $stats['local_deleted']++;
                            $stats['bytes_freed'] += $localSize;
                            continue;
                        }

                        $localDisk->delete($path);
                        $stats['local_deleted']++;
                        $stats['bytes_freed'] += $localSize;
                        $this->line("  [HAPUS LOKAL] Sisa lokal dibersihkan #{$asset->id}: {$path} (" . $this->formatBytes($localSize) . ')');
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        $this->error("  [GAGAL CEK] Asset #{$asset->id} ({$path}): " . $e->getMessage());
                    }
                }
            });
        }

        // Clean empty subdirectories under storage/app/public/designs if local files were deleted
        if ($deleteLocal && !$dryRun && $stats['local_deleted'] > 0) {
            $this->pruneEmptyLocalDesignDirectories($localDisk);
        }

        $this->newLine();
        $this->table(
            ['Ringkasan', 'Jumlah'],
            [
                ['Berhasil upload ke R2', number_format($stats['uploaded'], 0, ',', '.') . ' file (' . $this->formatBytes($stats['bytes_migrated']) . ')'],
                ['Sudah ada di R2 (DB disinkronkan)', number_format($stats['synced_existing'], 0, ',', '.') . ' file'],
                ['File lokal dihapus (ruang lega)', number_format($stats['local_deleted'], 0, ',', '.') . ' file (' . $this->formatBytes($stats['bytes_freed']) . ')'],
                ['File tidak ditemukan (skip)', number_format($stats['missing_both'], 0, ',', '.') . ' file'],
                ['Gagal diproses', number_format($stats['failed'], 0, ',', '.') . ' file'],
            ]
        );

        if ($dryRun) {
            $this->comment('Mode --dry-run selesai. Belum ada perubahan yang dilakukan.');
        } elseif ($stats['failed'] === 0 && !$deleteLocal && ($stats['uploaded'] > 0 || $stats['synced_existing'] > 0)) {
            $this->info('✓ Migrasi selesai! File lokal masih aman tersimpan sebagai backup.');
            $this->comment('Cek dulu preview & download di website. Jika semua sudah 100% aman, jalankan perintah ini untuk mengosongkan disk hosting:');
            $this->line('  php artisan r2:migrate-local --delete-local');
        } elseif ($stats['failed'] === 0) {
            $this->info('✓ Seluruh proses selesai tanpa error.');
        }

        return $stats['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    private function pruneEmptyLocalDesignDirectories($localDisk): void
    {
        try {
            $directories = $localDisk->allDirectories('designs');
            // Deepest paths first so parent directories become empty after children are removed
            usort($directories, fn (string $a, string $b) => strlen($b) <=> strlen($a));

            foreach ($directories as $dir) {
                if (empty($localDisk->files($dir)) && empty($localDisk->directories($dir))) {
                    $localDisk->deleteDirectory($dir);
                }
            }
        } catch (\Throwable) {
            // Non-fatal cleanup
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }
}
