<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Services\Saas\ReportCenterService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportCenterService $reports) {}

    public function index()
    {
        return view('saas.reports-index', [
            'reports' => ReportCenterService::PLATFORM_REPORTS,
        ]);
    }

    public function show(Request $request, string $report)
    {
        abort_unless(isset(ReportCenterService::PLATFORM_REPORTS[$report]), 404);
        $data = $this->reports->platformReport($report, $request);
        $format = strtolower((string) $request->query('format', 'html'));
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
        ]);
    }
}
