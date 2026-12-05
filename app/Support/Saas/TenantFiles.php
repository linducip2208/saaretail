<?php

namespace App\Support\Saas;

/**
 * Direktori upload terisolasi per tenant: `t/{slug}/...`.
 * Tanpa konteks tenant (instalasi tunggal/central) = folder apa adanya.
 */
final class TenantFiles
{
    public static function dir(string $folder): string
    {
        $folder = trim($folder, '/');
        $slug = TenantContext::get()?->slug;
        if (! $slug || ! \App\Services\Saas\TenantProvisioner::validSlug($slug)) {
            return $folder;
        }
        return 't/'.$slug.'/'.$folder;
    }
}
