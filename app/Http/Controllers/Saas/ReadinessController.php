<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Services\Saas\FinalizationReadinessService;
use Illuminate\Http\Request;

class ReadinessController extends Controller
{
    public function index(Request $request, FinalizationReadinessService $readiness)
    {
        $report = $readiness->report();
        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json(['data' => $report]);
        }

        return view('saas.readiness', ['report' => $report]);
    }
}
