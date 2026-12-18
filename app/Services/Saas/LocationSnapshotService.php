<?php

namespace App\Services\Saas;

use App\Models\Outlet;
use App\Models\Saas\Tenant;
use App\Support\Saas\TenantContext;

/**
 * Snapshot alamat cabang & company pada dokumen/transaksi historis.
 * Alamat berubah tidak boleh mengubah dokumen lama.
 */
class LocationSnapshotService
{
    public function forOutlet(?int $outletId): array
    {
        $outlet = $outletId ? Outlet::find($outletId) : null;
        $tenant = TenantContext::get();

        return [
            'branch_name_snapshot' => $outlet?->name,
            'branch_address_snapshot' => $outlet?->address,
            'branch_city_snapshot' => $outlet?->city,
            'branch_province_snapshot' => $outlet?->province,
            'branch_timezone_snapshot' => $outlet?->timezone ?: ($tenant?->timezone ?: 'Asia/Jakarta'),
            'company_name_snapshot' => $tenant?->company_name,
            'company_address_snapshot' => $tenant?->address,
            'company_legal_name_snapshot' => $tenant?->legal_name,
            'company_tax_id_snapshot' => $tenant?->tax_id,
        ];
    }

    public function forTenant(?Tenant $tenant): array
    {
        if (! $tenant) {
            return [];
        }

        return [
            'company_name_snapshot' => $tenant->company_name,
            'company_legal_name_snapshot' => $tenant->legal_name,
            'company_address_snapshot' => $tenant->address,
            'company_tax_id_snapshot' => $tenant->tax_id,
            'company_timezone_snapshot' => $tenant->timezone ?: 'Asia/Jakarta',
        ];
    }
}
