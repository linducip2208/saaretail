<?php

return [
    // Domain apex tempat SaaS berjalan; subdomain di bawahnya = tenant.
    'central_domain' => env('SAAS_CENTRAL_DOMAIN', 'pos-retail.test'),

    // Identifier database tenant: retail_tenant_{id}, id = 16 hex.
    'tenant_db_prefix' => env('TENANT_DB_PREFIX', 'retail_tenant_'),
    'tenant_db_host' => env('TENANT_DB_HOST', '127.0.0.1'),
    'tenant_db_port' => env('TENANT_DB_PORT', '3306'),

    // Koneksi provisioning terpisah (hak terbatas, server-side saja).
    'provisioning' => [
        'host' => env('PROVISION_DB_HOST', '127.0.0.1'),
        'port' => env('PROVISION_DB_PORT', '3306'),
        'username' => env('PROVISION_DB_USERNAME'),
        'password' => env('PROVISION_DB_PASSWORD'),
    ],

    // Plan default untuk tenant baru (trial).
    'trial_plan_slug' => env('SAAS_TRIAL_PLAN', 'starter'),
    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    // Secret HMAC webhook billing (jangan di-log).
    'webhook_secret' => env('SAAS_WEBHOOK_SECRET', ''),

    // Kunci verifikasi notifikasi Midtrans (kosong = provider midtrans nonaktif).
    'midtrans_server_key' => env('MIDTRANS_SERVER_KEY', ''),

    // Direktori file sqlite tenant (mode sqlite saja). Kosong = database/tenants.
    // Suite pengujian mengisi ini dengan direktori per-proses agar run paralel
    // tidak saling menghapus file tenant (lihat SaasTestCase).
    'tenant_sqlite_dir' => env('SAAS_TENANT_SQLITE_DIR'),

    // Batas global fallback bila plan tidak mendefinisikan.
    'defaults' => [
        'max_outlets' => 3,
        'max_users' => 10,
    ],
];
