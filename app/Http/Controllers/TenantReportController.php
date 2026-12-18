<?php

namespace App\Http\Controllers;

use App\Models\Saas\ReportExport;
use App\Models\Saas\ReportRun;
use App\Models\Saas\ReportSchedule;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\ReportCatalogService;
use App\Services\Saas\ReportCenterService;
use App\Services\Saas\ReportEngineService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\Request;

class TenantReportController extends Controller
{
    public function __construct(
        private ReportCenterService $reports,
        private ReportEngineService $engine,
        private ReportCatalogService $catalog,
    ) {}

    private function tenant(): Tenant|\Illuminate\Http\RedirectResponse
    {
        $tenant = TenantContext::get() ?? request()->attributes->get('tenant');
        if (! $tenant) {
            return redirect('/app')->withErrors(['tenant' => 'Konteks tenant diperlukan.']);
        }

        return $tenant;
    }

    private function allowedOutlets(): array
    {
        if (auth()->check() && method_exists(auth()->user(), 'getAccessibleOutletIds')) {
            return array_map('strval', auth()->user()->getAccessibleOutletIds());
        }

        return [];
    }

    public function index()
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        $catalog = $this->catalog->catalog();

        return view('app.pages.workspace-reports', [
            'tenant' => $tenant,
            'reports' => ReportCenterService::COMPANY_REPORTS,
            'catalog' => $catalog->where('scope', 'company')->groupBy('category'),
            'productCatalog' => $catalog->where('scope', 'product')->groupBy('product_slug'),
            'exports' => ReportExport::where('tenant_id', $tenant->getKey())->latest('id')->limit(10)->get(),
            'schedules' => ReportSchedule::where('tenant_id', $tenant->getKey())->latest('id')->limit(10)->get(),
        ]);
    }

    public function show(Request $request, string $report)
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless(isset(ReportCenterService::COMPANY_REPORTS[$report]), 404);
        $allowed = $this->allowedOutlets();
        $requestedOutlet = (string) ($request->input('outlet_id') ?: $request->input('branch_id') ?: '');
        if ($requestedOutlet !== '' && ! in_array($requestedOutlet, $allowed, true)) {
            abort(403, 'Outlet berada di luar scope akses Anda.');
        }
        $format = strtolower((string) $request->query('format', 'html'));
        $filters = $request->query();
        $filters['_allowed_outlet_ids'] = $allowed;
        $data = $this->engine->generate('company', $report, $filters, $tenant, auth()->user(), $format, $request->ip());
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
            'exports' => ReportExport::where('tenant_id', $tenant->getKey())->where('report_key', $report)->latest('id')->limit(10)->get(),
            'schedules' => ReportSchedule::where('tenant_id', $tenant->getKey())->where('report_key', $report)->latest('id')->limit(10)->get(),
        ]);
    }

    public function exportAsync(Request $request, string $report)
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless(isset(ReportCenterService::COMPANY_REPORTS[$report]), 404);
        $allowed = $this->allowedOutlets();
        $requestedOutlet = (string) ($request->input('outlet_id') ?: $request->input('branch_id') ?: '');
        if ($requestedOutlet !== '' && ! in_array($requestedOutlet, $allowed, true)) {
            abort(403, 'Outlet berada di luar scope akses Anda.');
        }
        $export = $this->engine->createExport(
            'company', $report, $request->only(['from', 'to', 'currency', 'product_id', 'outlet_id', 'branch_id', 'warehouse_id', 'threshold']),
            (string) $request->input('format', 'csv'), $tenant, auth()->user()
        );
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'report.export_requested', 'detail' => 'Export #'.$export->getKey().' '.$report.'.', 'ip' => $request->ip()]);

        return back()->with('success', 'Export async #'.$export->getKey().' dijadwalkan. Progress akan selesai diproses queue.');
    }

    public function schedule(Request $request, string $report)
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless(isset(ReportCenterService::COMPANY_REPORTS[$report]), 404);
        $data = $request->validate([
            'format' => 'nullable|in:csv,xlsx,pdf',
            'frequency' => 'nullable|in:daily,weekly,monthly',
            'from' => 'nullable|date', 'to' => 'nullable|date',
            'outlet_id' => 'nullable|string',
        ]);
        $allowed = $this->allowedOutlets();
        if (! empty($data['outlet_id']) && ! in_array((string) $data['outlet_id'], $allowed, true)) {
            abort(403, 'Outlet berada di luar scope akses Anda.');
        }
        $schedule = $this->engine->createSchedule(
            'company', $report, array_filter(['from' => $data['from'] ?? null, 'to' => $data['to'] ?? null, 'outlet_id' => $data['outlet_id'] ?? null]),
            $data['format'] ?? 'csv', $data['frequency'] ?? 'daily', $tenant, auth()->user()
        );
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'report.scheduled', 'detail' => 'Schedule #'.$schedule->getKey().' '.$report.'.', 'ip' => $request->ip()]);

        return back()->with('success', 'Jadwal laporan disimpan.');
    }

    public function downloadExport(ReportExport $export)
    {
        $tenant = $this->tenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($export->scope === 'company' && $export->tenant_id === $tenant->getKey(), 404);
        $path = $this->engine->downloadPath($export);
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'action' => 'report.downloaded', 'detail' => 'Download export #'.$export->getKey().' '.$export->report_key.'.', 'ip' => request()->ip()]);

        return response()->download($path, $export->file_name);
    }
}
