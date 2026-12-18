<?php

/**
 * Template role industri tenant (dipetakan ke permission operasional tenant）。
 * Role platform SAAS CORE tetap di saas_roles; template ini disinkronkan ke DB tenant.
 */
return [
    'roles' => [
        'company_admin' => [
            'name' => 'Company Administrator',
            'description' => 'Administrator perusahaan: master data, transaksi, pembelian, inventori, laporan, pengguna.',
            'permissions' => [
                'view-master-data', 'create-master-data', 'edit-master-data', 'delete-master-data',
                'view-transaksi', 'create-transaksi', 'edit-transaksi', 'delete-transaksi',
                'view-pembelian', 'create-pembelian', 'edit-pembelian', 'delete-pembelian',
                'view-finance', 'create-finance', 'edit-finance',
                'view-inventori', 'create-inventori', 'edit-inventori', 'delete-inventori',
                'view-operasional', 'create-operasional', 'edit-operasional', 'delete-operasional',
                'view-laporan', 'export-laporan', 'view-marketing', 'view-website', 'view-sistem',
                'create-sistem', 'edit-sistem', 'pos-access', 'dashboard-access',
            ],
        ],
        'finance_manager' => [
            'name' => 'Finance Manager',
            'description' => 'Mengelola keuangan, pembayaran, dan laporan keuangan.',
            'permissions' => [
                'view-finance', 'create-finance', 'edit-finance', 'view-transaksi',
                'view-pembelian', 'view-laporan', 'export-laporan', 'dashboard-access',
            ],
        ],
        'branch_manager' => [
            'name' => 'Branch Manager',
            'description' => 'Manajer cabang: operasional, stok, transaksi, laporan cabang.',
            'permissions' => [
                'view-master-data', 'create-master-data', 'edit-master-data',
                'view-transaksi', 'create-transaksi', 'edit-transaksi', 'delete-transaksi',
                'view-pembelian', 'create-pembelian', 'edit-pembelian',
                'view-inventori', 'create-inventori', 'edit-inventori',
                'view-operasional', 'create-operasional', 'edit-operasional',
                'view-laporan', 'export-laporan', 'pos-access', 'dashboard-access',
            ],
        ],
        'branch_supervisor' => [
            'name' => 'Branch Supervisor',
            'description' => 'Supervisor shift/cabang: transaksi, stok, laporan cabang.',
            'permissions' => [
                'view-transaksi', 'create-transaksi', 'edit-transaksi',
                'view-inventori', 'view-operasional', 'view-laporan',
                'pos-access', 'dashboard-access',
            ],
        ],
        'cashier' => [
            'name' => 'Cashier',
            'description' => 'Kasir: POS checkout, transaksi, lihat stok.',
            'permissions' => ['view-transaksi', 'create-transaksi', 'view-inventori', 'view-operasional', 'pos-access'],
        ],
        'operational_staff' => [
            'name' => 'Operational Staff',
            'description' => 'Staf operasional cabang.',
            'permissions' => [
                'view-master-data', 'view-transaksi', 'view-inventori',
                'view-operasional', 'create-operasional', 'edit-operasional', 'dashboard-access',
            ],
        ],
        'mechanic' => [
            'name' => 'Mechanic',
            'description' => 'Mekanik bengkel: work order, transaksi servis, stok spare part (view).',
            'permissions' => [
                'view-transaksi', 'create-transaksi', 'edit-transaksi', 'view-inventori',
                'view-operasional', 'view-master-data', 'dashboard-access',
            ],
        ],
        'laundry_operator' => [
            'name' => 'Laundry Operator',
            'description' => 'Operator laundry: order, tahap proses, serah terima.',
            'permissions' => [
                'view-transaksi', 'create-transaksi', 'edit-transaksi', 'view-operasional',
                'view-inventori', 'view-master-data', 'dashboard-access',
            ],
        ],
        'pharmacist' => [
            'name' => 'Pharmacist',
            'description' => 'Apoteker: dispensing, resep, stok/batch obat, laporan apotek.',
            'permissions' => [
                'view-transaksi', 'create-transaksi', 'edit-transaksi',
                'view-inventori', 'create-inventori', 'edit-inventori',
                'view-pembelian', 'view-laporan', 'export-laporan', 'pos-access', 'dashboard-access',
            ],
        ],
        'auditor' => [
            'name' => 'Auditor',
            'description' => 'Auditor: baca transaksi, stok, keuangan, dan export laporan.',
            'permissions' => [
                'view-transaksi', 'view-pembelian', 'view-finance', 'view-inventori',
                'view-operasional', 'view-laporan', 'export-laporan', 'dashboard-access',
            ],
        ],
        'read_only_user' => [
            'name' => 'Read-only User',
            'description' => 'Pengguna baca-saja.',
            'permissions' => ['view-master-data', 'view-transaksi', 'view-inventori', 'view-laporan', 'dashboard-access'],
        ],
    ],
];
