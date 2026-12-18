<?php

namespace App\Http\Controllers;

use App\Models\Saas\Tenant;
use App\Services\Saas\ReportCenterService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\Request;

class TenantReportController extends Controller
{
    public function __construct(private ReportCenterService $reports) {}

    private function tenant(): Tenant|\Illuminate\Http\RedirectResponse
    {
        $tenant = TenantContext::get() ?? request()->attributes->get('tenant');
        if (! $tenant) {
            return redirect('/app')->withErrors(['tenant' => 'Konteks tenant diperlukan.']);
        }

        return $tenant;
    }

    public function index()
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }

        return view('app.pages.workspace-reports', [
            'tenant' => $tenant,
            'reports' => ReportCenterService::COMPANY_REPORTS,
        ]);
    }

    public function show(Request $request, string $report)
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless(isset(ReportCenterService::COMPANY_REPORTS[$report]), 404);
        $data = $this->reports->companyReport($tenant, $report, $request);
        $format = strtolower((string) $request->query('format', 'html'));
        if (in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            return match ($format) {
                'csv' => $this->reports->csvResponse($data),
                'xlsx' => $this->reports->xlsxResponse($data),
                'pdf' => $this->reports->pdfResponse($data, app(\App\Services\Saas\WhiteLabelService::class)->brandForTenant($tenant)),
            };
        }

        return view('app.pages.workspace-report-show', [
            'tenant' => $tenant,
            'report' => $data,
            'reports' => ReportCenterService::COMPANY_REPORTS,
            'exportBase' => route('workspace.reports.show', $report),
        ]);
    }
}
