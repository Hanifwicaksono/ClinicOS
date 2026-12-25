<?php

/*
| Resilient Edge Mode
| Satu Edge Node di LAN klinik menjalankan aplikasi ClinicOS yang sama dengan
| database lokal. Setiap baris yang diubah dicatat di sync_changes lalu dikirim
| Sync Agent ke cloud ketika WAN tersedia; data cloud ditarik balik ke node.
*/
return [
    // true hanya di mesin Edge Node (LAN). Server cloud tetap false.
    'enabled' => (bool) env('EDGE_MODE', false),

    // Identitas node, didaftarkan di cloud lewat `php artisan edge:node-create`.
    'node_key' => env('EDGE_NODE_KEY'),
    'node_secret' => env('EDGE_NODE_SECRET'),
    'node_name' => env('EDGE_NODE_NAME', 'Edge Node LAN'),

    // Kode cabang tempat node ini dipasang (mis. C2); masuk ke nomor RM, tagihan, dan dokumen yang dibuat di Edge.
    'branch_code' => env('EDGE_BRANCH_CODE'),

    // Cloud: tautan unduh installer PC cabang di halaman Mode offline; kosong = installer belum tersedia.
    'installer_url' => env('EDGE_INSTALLER_URL'),

    // Alamat cloud tujuan sinkronisasi.
    'cloud_url' => rtrim((string) env('EDGE_CLOUD_URL', ''), '/'),
    'http_timeout' => (int) env('EDGE_HTTP_TIMEOUT', 10),

    // Program dump database untuk cadangan harian PC cabang (installer mengisi path MariaDB).
    'mysqldump' => env('EDGE_MYSQLDUMP', 'mysqldump'),

    // Data dianggap stale bila ada perubahan belum terkirim lebih lama dari ini.
    'stale_after_seconds' => (int) env('EDGE_STALE_AFTER', 300),

    // Toleransi selisih jam antara node dan cloud untuk tanda tangan HMAC.
    'signature_tolerance_seconds' => 300,
];
