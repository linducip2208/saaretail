<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasRole;
use App\Services\Saas\TenantRbacService;

class RbacController extends Controller
{
    public function index(TenantRbacService $rbac)
    {
        $platformRoles = SaasRole::with('permissions')->orderBy('name')->get();

        return view('saas.rbac', [
            'platformRoles' => $platformRoles,
            'industryMatrix' => $rbac->matrix(),
            'industryPermissions' => TenantRbacService::PERMISSION_DEFS,
        ]);
    }
}
