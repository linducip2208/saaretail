<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;

class AuditController extends Controller
{
    public function index()
    {
        return view('saas.audit', ['logs' => SaasAuditLog::latest()->paginate(30)]);
    }
}
