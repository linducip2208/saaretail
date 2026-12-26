<?php

namespace App\Services\Saas;

use App\Models\Saas\ReportDefinition;
use App\Models\Saas\ReportExport;
use App\Models\Saas\ReportRun;
use App\Models\Saas\ReportSchedule;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\SimpleXlsxService;
use App\Support\Saas\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Standar Report Engine: generate + audit run, preview, async export (queue),
 * schedule, download berotorisasi. Query tetap didelegasikan ke ReportCenterService
 * (platform/company) atau adapter produk (planned sampai repo di-mount).
 */
class ReportEngineService
{
    public function __construct(
        private ReportCenterService $reports,
        private ReportCatalogService $catalog,
    ) {}

    public function generate(string $scope, string $reportKey, array $filters = [], ?Tenant $tenant = null, $user = null, string $format = 'html', ?string $ip = null): array
    {
        $started = microtime(true);
        $def = $this->catalog->definition($reportKey, $scope);
        if (! $def || $def->scope !== $scope) {
            throw new InvalidArgumentException('Laporan tidak ditemukan pada scope ini: '.$reportKey);
        }
        if ($def->status !== 'available') {
            throw new InvalidArgumentException('Laporan '.$reportKey.' berstatus '.$def->status.' (adapter produk belum di-mount).');
        }
        $allowed = null;
        if ($scope === 'company' && $user && method_exists($user, 'getAccessibleOutletIds')) {
            $allowed = array_map('strval', $user->getAccessibleOutletIds());
        }
        if ($scope === 'company' && isset($filters['_allowed_outlet_ids']) && is_array($filters['_allowed_outlet_ids'])) {
            $allowed = array_map('strval', $filters['_allowed_outlet_ids']);
        }
        $queryFilters = $filters;
        unset($queryFilters['_allowed_outlet_ids']);
        $request = $filters instanceof Request ? $filters : Request::create('', 'GET', $queryFilters);
        try {
            $data = $scope === 'platform'
                ? $this->reports->platformReport($reportKey, $request)
                : $this->reports->companyReport($tenant, $reportKey, $request, $allowed);
            ReportRun::create([
                'report_key' => $reportKey, 'scope' => $scope, 'tenant_id' => $tenant?->getKey(),
                'user_id' => $user?->getKey() ?? auth()->id(), 'format' => $format,
                'filters' => $queryFilters, 'row_count' => count($data['rows'] ?? []),
                'status' => 'success', 'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'ip' => $ip ?? (app()->bound('request') ? request()->ip() : null),
            ]);
            SaasAuditLog::create([
                'tenant_id' => $tenant?->getKey(), 'saas_user_id' => $tenant ? null : ($user?->getKey() ?? auth('saas')->id()),
                'action' => 'report.generated', 'detail' => 'Generate '.$reportKey.' ('.$scope.') format '.$format.'.',
                'ip' => $ip,
            ]);

            return $data;
        } catch (\Throwable $e) {
            ReportRun::create([
                'report_key' => $reportKey, 'scope' => $scope, 'tenant_id' => $tenant?->getKey(),
                'user_id' => $user?->getKey() ?? auth()->id(), 'format' => $format,
                'filters' => $queryFilters, 'status' => 'failed',
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'error' => substr($e->getMessage(), 0, 1000),
            ]);
            throw $e;
        }
    }

    public function createExport(string $scope, string $reportKey, array $filters, string $format, ?Tenant $tenant, $user, ?int $scheduleId = null): ReportExport
    {
        $def = $this->catalog->definition($reportKey, $scope);
        if (! $def || $def->scope !== $scope || $def->status !== 'available') {
            throw new InvalidArgumentException('Laporan tidak tersedia untuk export: '.$reportKey);
        }
        $format = in_array($format, ['csv', 'xlsx', 'pdf'], true) ? $format : 'csv';
        if ($scope === 'company' && $user && method_exists($user, 'getAccessibleOutletIds')) {
            $filters['_allowed_outlet_ids'] = array_map('strval', $user->getAccessibleOutletIds());
        }
        $export = ReportExport::create([
            'report_key' => $reportKey, 'scope' => $scope,
            'tenant_id' => $tenant?->getKey(), 'user_id' => $user?->getKey(),
            'user_is_tenant' => $scope === 'company', 'filters' => $filters, 'format' => $format,
            'status' => 'queued', 'progress' => 0, 'schedule_id' => $scheduleId,
        ]);
        \App\Jobs\Saas\ExportReportJob::dispatch($export->getKey());

        return $export;
    }

    public function createSchedule(string $scope, string $reportKey, array $filters, string $format, string $frequency, ?Tenant $tenant, $user, ?\DateTimeInterface $nextRun = null): ReportSchedule
    {
        $def = $this->catalog->definition($reportKey, $scope);
        if (! $def || $def->scope !== $scope || $def->status !== 'available') {
            throw new InvalidArgumentException('Laporan tidak tersedia untuk dijadwalkan: '.$reportKey);
        }
        if ($scope === 'company' && $user && method_exists($user, 'getAccessibleOutletIds')) {
            $filters['_allowed_outlet_ids'] = array_map('strval', $user->getAccessibleOutletIds());
        }
        $frequency = in_array($frequency, ['daily', 'weekly', 'monthly'], true) ? $frequency : 'daily';

        return ReportSchedule::create([
            'report_key' => $reportKey, 'scope' => $scope, 'tenant_id' => $tenant?->getKey(),
            'user_id' => $user?->getKey(), 'user_is_tenant' => $scope === 'company',
            'filters' => $filters, 'format' => in_array($format, ['csv', 'xlsx', 'pdf'], true) ? $format : 'csv',
            'frequency' => $frequency, 'next_run_at' => $nextRun ?: now()->addDay(), 'active' => true,
        ]);
    }

    public function runDueSchedules(int $limit = 20): int
    {
        $due = ReportSchedule::where('active', true)->where('next_run_at', '<=', now())->orderBy('next_run_at')->limit($limit)->get();
        $count = 0;
        foreach ($due as $schedule) {
            try {
                $tenant = $schedule->tenant_id ? Tenant::find($schedule->tenant_id) : null;
                $user = null;
                if ($schedule->user_id) {
                    $user = $schedule->user_is_tenant && $tenant
                        ? \App\Models\User::find($schedule->user_id)
                        : \App\Models\Saas\SaasUser::find($schedule->user_id);
                }
                $export = $this->createExport($schedule->scope, $schedule->report_key, $schedule->filters ?? [], $schedule->format, $tenant, $user, $schedule->getKey());
                $next = match ($schedule->frequency) {
                    'weekly' => now()->addWeek(), 'monthly' => now()->addMonth(), default => now()->addDay(),
                };
                $schedule->update(['last_run_at' => now(), 'next_run_at' => $next]);
                SaasAuditLog::create([
                    'tenant_id' => $schedule->tenant_id, 'action' => 'report.schedule_run',
                    'detail' => 'Schedule #'.$schedule->getKey().' '.$schedule->report_key.' → export #'.$export->getKey().'.',
                ]);
                $count++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $count;
    }

    public function processExport(int $exportId): ReportExport
    {
        $export = ReportExport::findOrFail($exportId);
        if ($export->status === 'completed') {
            return $export;
        }
        $export->update(['status' => 'processing', 'progress' => 10, 'error' => null]);
        $tenant = $export->tenant_id ? Tenant::find($export->tenant_id) : null;
        $db = app(TenantDatabaseManager::class);
        $switched = false;
        try {
            if ($export->scope === 'company' && $tenant) {
                TenantContext::set($tenant);
                $db->useTenant($tenant->fresh());
                $switched = true;
            }
            $user = null;
            if ($export->user_id) {
                $user = $export->user_is_tenant && $tenant
                    ? \App\Models\User::find($export->user_id)
                    : \App\Models\Saas\SaasUser::find($export->user_id);
            }
            $data = $this->generate($export->scope, $export->report_key, $export->filters ?? [], $tenant, $user, $export->format);
            $export->update(['progress' => 50]);
            $fileName = 'report-'.$export->report_key.'-'.$export->getKey().'.'.$export->format;
            $disk = Storage::disk('local');
            $dir = 'report-exports/'.($export->tenant_id ?: 'platform');
            if ($export->format === 'pdf') {
                $bytes = Pdf::setOption('isPhpEnabled', true)->loadView('reports.pdf', [
                    'report' => $data,
                    'brand' => $tenant ? app(WhiteLabelService::class)->brandForTenant($tenant) : WhiteLabelService::DEFAULT_BRAND,
                ])->setPaper('a4', $data['orientation'] ?? 'portrait')->output();
                $disk->put($dir.'/'.$fileName, $bytes);
            } elseif ($export->format === 'xlsx') {
                $letters = [];
                foreach ($data['numeric_columns'] ?? [] as $idx) {
                    $n = (int) $idx;
                    $letter = '';
                    while ($n >= 0) { $letter = chr(65 + ($n % 26)).$letter; $n = intdiv($n, 26) - 1; }
                    $letters[] = $letter;
                }
                $summary = [];
                foreach ($data['meta'] ?? [] as $k => $v) {
                    $summary[] = [$k, is_array($v) ? implode(', ', $v) : $v];
                }
                $tmp = SimpleXlsxService::buildMulti($fileName, [
                    ['name' => 'Summary', 'headers' => ['Field', 'Value'], 'rows' => $summary],
                    ['name' => 'Detail', 'headers' => $data['columns'], 'rows' => $data['rows'], 'numericColumns' => $letters],
                ]);
                $disk->put($dir.'/'.$fileName, file_get_contents($tmp));
                @unlink($tmp);
            } else {
                $csv = "\xEF\xBB\xBF";
                $safe = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;
                $fh = fopen('php://temp', 'r+');
                fputcsv($fh, array_map($safe, $data['columns']));
                foreach ($data['rows'] as $row) { fputcsv($fh, array_map($safe, $row)); }
                if (! empty($data['totals'])) {
                    fputcsv($fh, []);
                    fputcsv($fh, ['TOTAL']);
                    foreach ($data['totals'] as $metric => $value) {
                        fputcsv($fh, [$metric, $value === null ? '' : $value, (($data['totals_complete'][$metric] ?? false) ? 'complete' : 'incomplete')]);
                    }
                }
                rewind($fh);
                $csv .= stream_get_contents($fh);
                fclose($fh);
                $disk->put($dir.'/'.$fileName, $csv);
            }
            $export->update([
                'status' => 'completed', 'progress' => 100, 'file_name' => $fileName,
                'file_path' => $dir.'/'.$fileName, 'row_count' => count($data['rows'] ?? []),
                'completed_at' => now(), 'expires_at' => now()->addHours(24),
            ]);
            SaasAuditLog::create([
                'tenant_id' => $export->tenant_id, 'action' => 'report.exported',
                'detail' => 'Export #'.$export->getKey().' '.$export->report_key.' ('.$export->format.') selesai.',
            ]);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'error' => substr($e->getMessage(), 0, 1000), 'progress' => 100]);
            throw $e;
        } finally {
            if ($switched) {
                $db->restoreCentral();
            }
        }

        return $export->fresh();
    }

    public function downloadPath(ReportExport $export): string
    {
        if ($export->status !== 'completed' || ! $export->file_path) {
            abort(409, 'Export belum selesai.');
        }
        if ($export->expires_at && $export->expires_at->isPast()) {
            $export->update(['status' => 'expired']);
            abort(410, 'Export sudah kedaluwarsa.');
        }
        if (! Storage::disk('local')->exists($export->file_path)) {
            abort(404, 'File export tidak ditemukan.');
        }

        return Storage::disk('local')->path($export->file_path);
    }
}
