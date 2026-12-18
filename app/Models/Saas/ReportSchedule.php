<?php

namespace App\Models\Saas;

class ReportSchedule extends SaasModel
{
    protected $table = 'report_schedules';

    protected $fillable = [
        'report_key', 'scope', 'tenant_id', 'user_id', 'user_is_tenant', 'filters',
        'format', 'frequency', 'next_run_at', 'last_run_at', 'active',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array', 'next_run_at' => 'datetime', 'last_run_at' => 'datetime', 'active' => 'boolean', 'user_is_tenant' => 'boolean'];
    }
}
