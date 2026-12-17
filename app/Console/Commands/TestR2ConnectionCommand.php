<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestR2ConnectionCommand extends Command
{
    protected $signature = 'r2:test';

    protected $description = 'Uji koneksi baca, tulis, dan hapus ke Cloudflare R2 sebelum migrasi file';

    public function handle(): int
    {
        $config = config('filesystems.disks.r2', []);
        $missing = [];

        foreach (['key' => 'CLOUDFLARE_R2_ACCESS_KEY_ID', 'secret' => 'CLOUDFLARE_R2_SECRET_ACCESS_KEY', 'bucket' => 'CLOUDFLARE_R2_BUCKET', 'endpoint' => 'CLOUDFLARE_R2_ENDPOINT'] as $cfgKey => $envName) {
            if (empty($config[$cfgKey])) {
                $missing[] = $envName;
            }
        }

        if (!empty($missing)) {
            $this->error('Konfigurasi Cloudflare R2 belum lengkap di .env:');
            foreach ($missing as $envName) {
                $this->line("  - {$envName} masih kosong");
            }
            $this->newLine();
            $this->comment('Isi variabel di atas pada file .env lalu jalankan: php artisan optimize:clear');

            return Command::FAILURE;
        }

        $this->info('Menguji koneksi ke Cloudflare R2...');
        $this->line('  Bucket   : ' . $config['bucket']);
        $this->line('  Endpoint : ' . $config['endpoint']);
        $this->line('  Region   : ' . ($config['region'] ?: 'auto'));
        $this->line('  Active ARCHIVE_DISK : ' . config('filesystems.archive_disk', 'public'));
        $this->newLine();

        // Enable exceptions outside unit tests so S3/R2 errors show exact root cause
        if (!app()->runningUnitTests()) {
            Storage::purge('r2');
            config(['filesystems.disks.r2.throw' => true]);
        }

        $probePath = '_r2_connection_probe_' . now()->format('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.txt';
        $probeContent = 'Gemini Art R2 Connection OK - ' . now()->toIso8601String();

        try {
            $r2 = Storage::disk('r2');

            $this->line('1/4 Menulis file uji ke R2...');
            $written = $r2->put($probePath, $probeContent);
            if ($written === false) {
                throw new \RuntimeException('Gagal menulis file uji ke R2 (put mengembalikan false).');
            }

            $this->line('2/4 Memverifikasi keberadaan & ukuran file...');
            if (!$r2->exists($probePath)) {
                throw new \RuntimeException('File uji tidak ditemukan di R2 setelah ditulis.');
            }
            $size = $r2->size($probePath);
            if ($size !== strlen($probeContent)) {
                throw new \RuntimeException("Ukuran file di R2 ({$size} B) tidak cocok dengan aslinya (" . strlen($probeContent) . ' B).');
            }

            $this->line('3/4 Membaca kembali isi file dari R2...');
            $readBack = $r2->get($probePath);
            if ($readBack !== $probeContent) {
                throw new \RuntimeException('Isi file yang dibaca kembali dari R2 tidak cocok.');
            }

            $this->line('4/4 Menghapus file uji dari R2...');
            $r2->delete($probePath);

            $this->newLine();
            $this->info('✓ Koneksi Cloudflare R2 BERHASIL 100% (tulis, verifikasi, baca, dan hapus berjalan normal).');

            if (config('filesystems.archive_disk') !== 'r2') {
                $this->warn('Catatan: ARCHIVE_DISK saat ini masih "' . config('filesystems.archive_disk', 'public') . '". Ubah ke ARCHIVE_DISK=r2 di .env agar upload baru langsung masuk R2.');
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->newLine();
            $this->error('✗ Gagal terhubung ke Cloudflare R2:');
            $this->line('  ' . $e->getMessage());
            $this->newLine();
            $this->comment('Periksa kembali CLOUDFLARE_R2_ENDPOINT (tanpa nama bucket di belakang), ACCESS_KEY_ID, SECRET_ACCESS_KEY, dan izin Token (Object Read & Write).');

            // Best-effort cleanup if probe file was created before failure
            try {
                Storage::disk('r2')->delete($probePath);
            } catch (\Throwable) {
            }

            return Command::FAILURE;
        }
    }
}
