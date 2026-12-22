<?php

return [
    'app_name' => 'Laatansa Monitoring',
    'company_name' => 'Laatansa Agung Digital Printing',
    'base_url' => env('BASE_URL') ?: env('APP_URL', 'http://127.0.0.1:8001'),
    // Kosongkan untuk memakai storage/app/qrcodes (default, aman untuk hosting).
    'qrcode_folder' => env('QRCODE_FOLDER') ?: null,
    'seed_passwords' => [
        'admin' => env('SEED_ADMIN_PASSWORD', ''),
        'online1' => env('SEED_ONLINE_PASSWORD', ''),
        'op_spanduk' => env('SEED_OP_SPANDUK_PASSWORD', ''),
        'op_stiker' => env('SEED_OP_STIKER_PASSWORD', ''),
        'op_a3' => env('SEED_OP_A3_PASSWORD', ''),
        'qc1' => env('SEED_QC_PASSWORD', ''),
    ],
];
