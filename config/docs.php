<?php

return [
    'title' => 'Dokumentasi SAARetail',
    'description' => 'Dokumentasi lengkap SAARetail & SAAS CORE: landing CMS, panel admin /saas, workspace tenant, POS Retail, POS RestO, Bengkel, Laundry, Apotek, API, dan operasional — dilengkapi screenshot asli aplikasi.',
    'sections' => [
        'start' => [
            'title' => 'Mulai',
            'description' => 'Kenali platform SAARetail & SAAS CORE, cara daftar trial, dan cara masuk ke panel admin maupun aplikasi toko.',
            'icon' => 'rocket',
        ],
        'website' => [
            'title' => 'Website & CMS',
            'description' => 'Landing page yang dikelola penuh dari CMS, template, section builder, konten, dan analitik UTM.',
            'icon' => 'world',
        ],
        'saas-admin' => [
            'title' => 'Panel SaaS (/saas)',
            'description' => 'Panduan superadmin: dashboard, tenant, produk & audit, plan, billing, payment gateway, provisioning, staff, RBAC, keamanan, server, backup, lisensi, reseller, dan support.',
            'icon' => 'layout-dashboard',
        ],
        'tenant' => [
            'title' => 'Workspace Tenant',
            'description' => 'Panel perusahaan/tenant di /app/workspace dan aplikasi operasional POS Retail di /app.',
            'icon' => 'building',
        ],
        'pos-retail' => [
            'title' => 'POS Retail',
            'description' => 'Kasir /pos, inventori & pembelian, pelanggan & loyalitas, laporan keuangan, serta operasional toko.',
            'icon' => 'shopping-cart',
        ],
        'verticals' => [
            'title' => 'Aplikasi Vertikal',
            'description' => 'POS RestO, POS Bengkel, POS Laundry, dan POS Apotek dengan database tenant terisolasi.',
            'icon' => 'apps',
        ],
        'integration' => [
            'title' => 'API & Integrasi',
            'description' => 'REST API v1, autentikasi token/API key, webhook, OpenAPI, dan Postman collection.',
            'icon' => 'code',
        ],
        'operations' => [
            'title' => 'Operasional & Rilis',
            'description' => 'Deployment, update, backup-restore, PWA, lisensi, roadmap, dan TODO pengembangan.',
            'icon' => 'settings',
        ],
    ],
    'featured' => [
        'landing-home' => ['title' => 'Landing Page CMS', 'path' => '/', 'doc' => 'website/landing-page', 'desc' => 'Template mockup dengan katalog produk & harga dari database.'],
        'saas-dashboard' => ['title' => 'Dashboard Admin /saas', 'path' => '/saas', 'doc' => 'saas-admin/masuk-dashboard', 'desc' => 'Metronic admin panel: monitoring server, tenant, langganan, dan keuangan.'],
        'saas-cms-landing' => ['title' => 'Landing Page Builder', 'path' => '/saas/cms/landing', 'doc' => 'website/landing-builder', 'desc' => 'Kelola konten, template, urutan section, dan form kontak dari CMS.'],
        'saas-mobile' => ['title' => 'Responsive Mobile', 'path' => '/saas', 'doc' => 'saas-admin/masuk-dashboard', 'desc' => 'Sidebar drawer, tabel adaptif, dan navigasi nyaman di ponsel.'],
    ],
];
