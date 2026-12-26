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

    // Tripay (payment gateway utama SAAS CORE & POS) - fallback env; kredensial
    // produksi sebaiknya disimpan lewat admin /saas/payment-gateways (terenkripsi).
    'tripay_api_key' => env('TRIPAY_API_KEY', ''),
    'tripay_private_key' => env('TRIPAY_PRIVATE_KEY', ''),
    'tripay_merchant_code' => env('TRIPAY_MERCHANT_CODE', ''),
    'tripay_mode' => env('TRIPAY_MODE', 'sandbox'),
    'tripay_base_url' => env('TRIPAY_BASE_URL', ''),

    // Registry driver payment gateway SaaS (tambah adapter baru di sini, bukan di controller).
    'payment_drivers' => [
        'tripay' => \App\Services\Saas\Payment\TripayPaymentAdapter::class,
        'midtrans' => \App\Services\Saas\Payment\MidtransPaymentAdapter::class,
        'manual' => \App\Services\Saas\Payment\ManualPaymentAdapter::class,
    ],
    'payment_driver_labels' => [
        'tripay' => 'Tripay (closed payment)',
        'midtrans' => 'Midtrans (webhook)',
        'manual' => 'Manual / HMAC generik',
    ],

    // Format provider pembayaran POS yang didukung (dipakai validasi & form admin).
    'pos_payment_formats' => [
        'rest-redirect' => 'REST Redirect',
        'rest-api' => 'REST API',
        'qr-static' => 'QR Static',
        'tripay' => 'Tripay (Closed Payment)',
    ],

    // Direktori file sqlite tenant (mode sqlite saja). Kosong = database/tenants.
    // Suite pengujian mengisi ini dengan direktori per-proses agar run paralel
    // tidak saling menghapus file tenant (lihat SaasTestCase).
    'tenant_sqlite_dir' => env('SAAS_TENANT_SQLITE_DIR'),

    // Batas global fallback bila plan tidak mendefinisikan.
    'defaults' => [
        'max_outlets' => 3,
        'max_users' => 10,
        'max_products' => null,
    ],

    // Versi kontrak API Core (dikirim ke produk untuk validasi kompatibilitas).
    'core_api_version' => env('SAAS_CORE_API_VERSION', '1.0.0'),
    'app_version' => env('SAAS_APP_VERSION', '2.61.0'),

    // Rate limit default per API key / tenant untuk API Core v1 (request/menit).
    'core_api_rate_limit_per_minute' => (int) env('SAAS_CORE_API_RATE_LIMIT', 120),
    // Bobot biaya per endpoint (path => unit) agar endpoint berat lebih hemat kuota.
    'core_api_route_weights' => [
        'api/core/v1/financial/summary' => 5,
        'api/core/v1/reports/catalog' => 2,
        'api/core/v1/reports/metadata' => 2,
        'api/core/v1/inventory/balances' => 2,
        'api/core/v1/inventory/transfers' => 2,
    ],

    // Masa tenggang lisensi setelah expires_at sebelum dianggap tidak berlaku.
    'license_grace_days' => (int) env('SAAS_LICENSE_GRACE_DAYS', 7),

    // Sinkronisasi kurs otomatis dari API JSON eksternal (opsional; kosong = nonaktif).
    'exchange_rate_sync' => [
        'url' => env('SAAS_EXCHANGE_RATE_URL', ''),
        'api_key' => env('SAAS_EXCHANGE_RATE_KEY', ''),
        'key_param' => env('SAAS_EXCHANGE_RATE_KEY_PARAM', 'apikey'),
        'rates_path' => env('SAAS_EXCHANGE_RATE_PATH', 'rates'),
        'base' => env('SAAS_EXCHANGE_RATE_BASE', 'IDR'),
        'fallback' => [
            'url' => env('SAAS_EXCHANGE_RATE_FALLBACK_URL', ''),
            'api_key' => env('SAAS_EXCHANGE_RATE_FALLBACK_KEY', ''),
            'key_param' => env('SAAS_EXCHANGE_RATE_FALLBACK_KEY_PARAM', 'apikey'),
            'rates_path' => env('SAAS_EXCHANGE_RATE_FALLBACK_PATH', 'rates'),
            'base' => env('SAAS_EXCHANGE_RATE_FALLBACK_BASE', 'IDR'),
        ],
        // Provider tambahan (JSON array): [{"name":"...","url":"...","api_key":"...","key_param":"apikey","rates_path":"rates","base":"IDR"}]
        'extra_providers' => json_decode((string) env('SAAS_EXCHANGE_RATE_PROVIDERS', '[]'), true) ?: [],
    ],

    // SSO OIDC (opsional; enabled=false default). Endpoint boleh diisi eksplisit atau via discovery issuer.
    'oidc' => [
        'enabled' => (bool) env('SAAS_OIDC_ENABLED', false),
        'issuer' => env('SAAS_OIDC_ISSUER', ''),
        'client_id' => env('SAAS_OIDC_CLIENT_ID', ''),
        'client_secret' => env('SAAS_OIDC_CLIENT_SECRET', ''),
        'redirect_uri' => env('SAAS_OIDC_REDIRECT_URI', ''),
        'scopes' => env('SAAS_OIDC_SCOPES', 'openid email profile'),
        'authorize_endpoint' => env('SAAS_OIDC_AUTHORIZE_ENDPOINT', ''),
        'token_endpoint' => env('SAAS_OIDC_TOKEN_ENDPOINT', ''),
        'userinfo_endpoint' => env('SAAS_OIDC_USERINFO_ENDPOINT', ''),
        'auto_provision' => (bool) env('SAAS_OIDC_AUTO_PROVISION', false),
    ],

    // Adapter notifikasi eksternal (kosong = channel skipped, tidak pernah hardcode).
    'notification_webhook_url' => env('SAAS_NOTIFICATION_WEBHOOK_URL', ''),
    'whatsapp_endpoint' => env('SAAS_WHATSAPP_ENDPOINT', ''),
    'whatsapp_token' => env('SAAS_WHATSAPP_TOKEN', ''),
    'push_endpoint' => env('SAAS_PUSH_ENDPOINT', ''),
    // Web Push (VAPID) untuk perangkat pelanggan: private key PEM (wajib), public key opsional (diturunkan dari private).
    'web_push' => [
        'public_key' => env('SAAS_VAPID_PUBLIC_KEY', ''),
        'private_key' => env('SAAS_VAPID_PRIVATE_KEY', ''),
        'subject' => env('SAAS_VAPID_SUBJECT', ''),
    ],
    'notification_rate_limit_per_minute' => (int) env('SAAS_NOTIFICATION_RATE_LIMIT', 60),

    // Adapter migrasi produk untuk provisioning Product Tenant terisolasi.
    // Path migrasi produk eksternal harus disediakan (mount/bundle dari repo produk);
    // jika kosong/tidak ada, provisioning produk tersebut gagal aman (tidak ada skema palsu).
    'product_adapters' => [
        'pos-retail' => [
            'migrations_path' => env('POS_RETAIL_MIGRATIONS_PATH', base_path('database/migrations')),
            'required_tables' => ['users', 'outlets'],
        ],
        'pos-resto' => [
            'migrations_path' => env('POS_RESTO_MIGRATIONS_PATH', base_path('database/product-migrations/pos-resto')),
            'required_tables' => ['users', 'outlets'],
            'domain_tables' => ['resto_tables', 'menu_categories', 'menu_items', 'reservations', 'resto_orders', 'resto_order_items', 'kitchen_tickets'],
        ],
        'pos-bengkel' => [
            'migrations_path' => env('POS_BENGKEL_MIGRATIONS_PATH', base_path('database/product-migrations/pos-bengkel')),
            'required_tables' => ['users', 'branches'],
            'outlet_table' => 'branches',
            'domain_tables' => ['customers', 'vehicles', 'spare_parts', 'work_orders', 'work_order_items', 'work_order_status_histories'],
        ],
        'pos-laundry' => [
            'migrations_path' => env('POS_LAUNDRY_MIGRATIONS_PATH', base_path('database/product-migrations/pos-laundry')),
            'required_tables' => ['users', 'outlets'],
            'domain_tables' => ['customers', 'laundry_services', 'laundry_orders', 'laundry_order_items', 'laundry_status_histories', 'laundry_pickups'],
        ],
        'pos-apotek' => [
            'migrations_path' => env('POS_APOTEK_MIGRATIONS_PATH', base_path('database/product-migrations/pos-apotek')),
            'required_tables' => ['users', 'outlets'],
            'domain_tables' => ['medicines', 'medicine_batches', 'prescriptions', 'prescription_items', 'dispensing_logs'],
        ],
    ],

    // Kebijakan prorasi ganti plan.
    'proration_enabled' => (bool) env('SAAS_PRORATION_ENABLED', true),
];
