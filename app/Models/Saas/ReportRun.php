<?php

namespace App\Models\Saas;

class ReportRun extends SaasModel
{
    protected $table = 'report_runs';

    protected $fillable = [
        'report_key', 'scope', 'tenant_id', 'user_id', 'format', 'filters',
        'row_count', 'status', 'duration_ms', 'ip', 'error',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }
}
