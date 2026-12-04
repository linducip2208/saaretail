<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\BrandService;
use Illuminate\Http\JsonResponse;

/**
 * Public branding for the Flutter cashier app (splash/login/header).
 *
 * License-gated (RequirePairApi) but no auth token required so the
 * app can render branding before login. Returns PUBLIC data only —
 * never license secrets, keys, or internal settings.
 *
 * The app must cache this response locally and keep working offline;
 * POS transactions never depend on this endpoint.
 */
class BrandController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => BrandService::toApiArray(),
        ]);
    }
}
