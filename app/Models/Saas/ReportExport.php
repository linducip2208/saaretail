<?php

namespace App\Models\Saas;

class ReportExport extends SaasModel
{
    protected $table = 'report_exports';

    protected $fillable = [
        'report_key', 'scope', 'tenant_id', 'user_id', 'user_is_tenant', 'filters',
        'format', 'status', 'progress', 'file_name', 'file_path', 'row_count',
        'error', 'expires_at', 'completed_at', 'schedule_id',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array', 'expires_at' => 'datetime', 'completed_at' => 'datetime',
            'user_is_tenant' => 'boolean',
        ];
    }
}
