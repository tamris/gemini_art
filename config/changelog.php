<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Current Application Release Version
    |--------------------------------------------------------------------------
    |
    | Naikkan nomor versi ini (misal '1.1.0' -> '1.2.0') dan tambahkan entri
    | baru paling atas di array 'releases' di bawah setiap kali merilis fitur
    | baru. Format tanggal otomatis ditampilkan sebagai dd/mm/yyyy.
    |
    */
    'version' => '1.1.0',

    'releases' => [
        [
            'version' => '1.1.0',
            'date' => '2026-12-02',
            'items' => [
                [
                    'title' => 'Arsip Cloud (Sampah & Pulihkan)',
                    'description' => 'Berkas terhapus masuk tab Sampah dulu dan bisa dipulihkan satuan atau sekaligus; hapus permanen khusus Owner.',
                ],
                [
                    'title' => 'Kas Laci vs Non-Tunai',
                    'description' => 'Saldo tunai laci dipisahkan dari pembayaran QRIS & Transfer Bank agar rekonsiliasi harian lebih akurat.',
                ],
                [
                    'title' => 'Invoice Gabungan & Pelunasan Massal',
                    'description' => 'Pilih beberapa order sekaligus untuk cetak 1 Invoice A4 atau lunasi bersamaan.',
                ],
                [
                    'title' => 'Order Ulang & Edit Order',
                    'description' => 'Autocomplete pelanggan lama, tombol "+ Order Lagi", dan edit order dengan pengaman finansial.',
                ],
                [
                    'title' => 'Laporan Keuangan & Status Vendor',
                    'description' => 'Perhitungan HPP proporsional, badge status email vendor, dan notifikasi yang hilang otomatis.',
                ],
                [
                    'title' => 'Keamanan Sesi Harian (05:00 WIB)',
                    'description' => 'Sesi login otomatis berakhir setiap pukul 05:00 WIB agar komputer kasir & desainer tetap aman setiap pagi.',
                ],
            ],
        ],
    ],
];
