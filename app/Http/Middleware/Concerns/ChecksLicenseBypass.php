<?php

namespace App\Http\Middleware\Concerns;

use Illuminate\Http\Request;

/**
 * Aturan bypass lisensi untuk pengembangan lokal.
 *
 * Dipakai bersama oleh RequirePair (web) dan RequirePairApi (api) supaya
 * perilakunya identik: hanya aktif bila LICENSE_DEV_BYPASS=true, environment
 * local/testing, dan host berupa localhost / *.test / *.localhost.
 */
trait ChecksLicenseBypass
{
    protected function devBypass(Request $request): bool
    {
        if (! config('license.dev_bypass')) {
            return false;
        }

        if (! app()->environment(['local', 'testing'])) {
            return false;
        }

        $host = strtolower($request->getHost());

        return $host === 'localhost'
            || $host === '127.0.0.1'
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    }
}
