<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\ReportExport;
use App\Models\Saas\ReportRun;
use App\Models\Saas\ReportSchedule;
use App\Services\Saas\ReportCatalogService;
use App\Services\Saas\ReportCenterService;
use App\Services\Saas\ReportEngineService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private ReportCenterService $reports,
        private ReportEngineService $engine,
        private ReportCatalogService $catalog,
    ) {}

    public function index()
    {
        $catalog = $this->catalog->catalog();

        return view('saas.reports-index', [
            'reports' => ReportCenterService::PLATFORM_REPORTS,
            'catalog' => $catalog->where('scope', 'platform')->groupBy('category'),
            'planned' => $catalog->where('status', 'planned')->groupBy('product_slug'),
            'schedules' => ReportSchedule::where('scope', 'platform')->latest('id')->limit(10)->get(),
            'exports' => ReportExport::where('scope', 'platform')->latest('id')->limit(10)->get(),
        ]);
    }

    public function show(Request $request, string $report)
    {
        abort_unless(isset(ReportCenterService::PLATFORM_REPORTS[$report]), 404);
        $format = strtolower((string) $request->query('format', 'html'));
        $data = $this->engine->generate('platform', $report, $request->query(), null, auth('saas')->user(), $format, $request->ip());
        if (in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            return match ($format) {
                'csv' => $this->reports->csvResponse($data),
                'xlsx' => $this->reports->xlsxResponse($data),
                'pdf' => $this->reports->pdfResponse($data),
            };
        }

        return view('saas.report-show', [
            'report' => $data,
            'reports' => ReportCenterService::PLATFORM_REPORTS,
            'exportBase' => route('saas.reports.show', $report),
            'schedules' => ReportSchedule::where('scope', 'platform')->where('report_key', $report)->latest('id')->limit(10)->get(),
            'exports' => ReportExport::where('scope', 'platform')->where('report_key', $report)->latest('id')->limit(10)->get(),
        ]);
    }

    public function exportAsync(Request $request, string $report)
    {
        abort_unless(isset(ReportCenterService::PLATFORM_REPORTS[$report]), 404);
        $export = $this->engine->createExport(
            'platform', $report, $request->only(['from', 'to', 'currency']),
            (string) $request->input('format', 'csv'), null, auth('saas')->user()
        );

        return back()->with('success', 'Export async #'.$export->getKey().' dijadwalkan.');
    }

    public function schedule(Request $request, string $report)
    {
        abort_unless(isset(ReportCenterService::PLATFORM_REPORTS[$report]), 404);
        $data = $request->validate([
            'format' => 'nullable|in:csv,xlsx,pdf',
            'frequency' => 'nullable|in:daily,weekly,monthly',
            'from' => 'nullable|date', 'to' => 'nullable|date',
        ]);
        $this->engine->createSchedule(
            'platform', $report, ['from' => $data['from'] ?? null, 'to' => $data['to'] ?? null],
            $data['format'] ?? 'csv', $data['frequency'] ?? 'daily', null, auth('saas')->user()
        );

        return back()->with('success', 'Jadwal laporan disimpan.');
    }

    public function downloadExport(ReportExport $export)
    {
        abort_unless($export->scope === 'platform', 404);
        $path = $this->engine->downloadPath($export);
        \App\Models\Saas\SaasAuditLog::create([
            'saas_user_id' => auth('saas')->id(), 'action' => 'report.downloaded',
            'detail' => 'Download export #'.$export->getKey().' '.$export->report_key.'.', 'ip' => request()->ip(),
        ]);

        return response()->download($path, $export->file_name);
    }
}
