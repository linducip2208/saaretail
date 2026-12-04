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
    public function getConnectionName()
    {
        if (app()->runningUnitTests()) {
            return null;
        }
        $driver = config('database.connections.central.database');
        if ($driver === ':memory:' || config('database.default') === 'sqlite') {
            return null;
        }
        return 'central';
    }
}
