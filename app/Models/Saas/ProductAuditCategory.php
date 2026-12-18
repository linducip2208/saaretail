<?php

namespace App\Models\Saas;

class ProductAuditCategory extends SaasModel
{
    public const STATUSES = ['pass', 'warning', 'fail', 'not_audited'];

    protected $fillable = [
        'product_audit_id', 'category_key', 'category_name', 'score', 'status',
        'findings', 'recommendations', 'evidence', 'audited_at',
    ];

    protected function casts(): array
    {
        return ['score' => 'integer', 'audited_at' => 'datetime'];
    }

    public function audit()
    {
        return $this->belongsTo(ProductAudit::class, 'product_audit_id');
    }
}
