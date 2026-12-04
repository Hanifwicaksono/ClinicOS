<?php

/*
| Resilient Edge Mode
| Satu Edge Node di LAN klinik menjalankan aplikasi ClinicOS yang sama dengan
| database lokal. Aksi antrean dicatat ke outbox lalu dikirim Sync Agent ke
| cloud ketika WAN tersedia.
*/
return [
    // true hanya di mesin Edge Node (LAN). Server cloud tetap false.
    'enabled' => (bool) env('EDGE_MODE', false),

    // Identitas node, didaftarkan di cloud lewat `php artisan edge:node-create`.
    'node_key' => env('EDGE_NODE_KEY'),
    'node_secret' => env('EDGE_NODE_SECRET'),
    'node_name' => env('EDGE_NODE_NAME', 'Edge Node LAN'),

    // Alamat cloud tujuan sinkronisasi.
    'cloud_url' => rtrim((string) env('EDGE_CLOUD_URL', ''), '/'),
    'http_timeout' => (int) env('EDGE_HTTP_TIMEOUT', 10),

    // Sync Agent
    'batch_size' => (int) env('EDGE_SYNC_BATCH', 50),
    'max_attempts' => (int) env('EDGE_SYNC_MAX_ATTEMPTS', 8),
    'sending_timeout_seconds' => 120,

    // Data dianggap stale bila ada operasi pending lebih lama dari ini.
    'stale_after_seconds' => (int) env('EDGE_STALE_AFTER', 300),

    // Toleransi selisih jam antara node dan cloud untuk tanda tangan HMAC.
    'signature_tolerance_seconds' => 300,
];
