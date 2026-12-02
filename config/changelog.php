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
    'version' => '1.1.1',

    'releases' => [
        [
            'version' => '1.1.1',
            'date' => '2026-12-03',
            'items' => [
                [
                    'title' => 'Atur Menu Sidebar & Mode Ringkas',
                    'description' => 'Sembunyikan menu yang jarang dipakai lewat ikon pengaturan di bawah sidebar; tersimpan khusus per akun di HP maupun laptop.',
                ],
                [
                    'title' => 'Mini Sidebar (Mode Ikon)',
                    'description' => 'Ciutkan sidebar di layar monitor atau tablet lewat tombol menu (atau Ctrl+B) agar ruang kerja lebih lega.',
                ],
                [
                    'title' => 'Tampilan HP & Tablet Lebih Rapi',
                    'description' => 'Daftar Order, Buku Kas, dan Piutang kini tampil dalam kartu ringkas di HP, serta perbaikan kontras unggah file di mode gelap.',
                ],
                [
                    'title' => 'Auto-Assign Desainer & Konfirmasi Logout',
                    'description' => 'Order buatan desainer otomatis terhubung ke akun sendiri, dan tombol keluar kini dilengkapi konfirmasi agar tidak salah tekan.',
                ],
            ],
        ],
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
