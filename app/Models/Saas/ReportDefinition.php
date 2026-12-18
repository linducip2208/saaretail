<?php

namespace App\Models\Saas;

class ReportDefinition extends SaasModel
{
    protected $table = 'report_definitions';

    protected $fillable = [
        'report_key', 'name', 'description', 'scope', 'product_slug', 'category', 'data_source',
        'permission', 'filters', 'calculation_rules', 'formats', 'branch_scope', 'tenant_scope',
        'reconciliation_method', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array', 'formats' => 'array', 'branch_scope' => 'boolean',
            'tenant_scope' => 'boolean',
        ];
    }
}
