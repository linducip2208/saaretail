<?php

namespace App\Models\Saas;

use Illuminate\Database\Eloquent\Model;

/**
 * Basis semua model CENTRAL SaaS.
 *
 * Produksi: memakai koneksi `central` eksplisit agar tidak pernah ikut
 * ter-switch ke database tenant saat TenantDatabaseManager aktif.
 * Testing (sqlite :memory:): kembali ke koneksi default karena tiap
 * koneksi :memory: adalah database terpisah.
 */
abstract class SaasModel extends Model
{
    /**
     * Selalu koneksi central — JANGAN PERNAH ikut ter-switch ke database
     * tenant, baik di produksi maupun testing. Suite pengujian meniru
     * topologi produksi: central :memory: dimigrasi terpisah.
     */
    public function getConnectionName()
    {
        return 'central';
    }
}
