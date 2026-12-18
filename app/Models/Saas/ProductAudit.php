<?php

namespace App\Models\Saas;

class ProductAudit extends SaasModel
{
    public const STATUSES = ['pass', 'warning', 'fail', 'not_audited'];

    protected $fillable = [
        'product_id', 'audited_by_saas_user_id', 'title', 'audit_type', 'overall_score',
        'overall_status', 'summary', 'source', 'repository_branch', 'repository_commit_sha', 'audited_at',
    ];

    protected function casts(): array
    {
        return ['audited_at' => 'datetime', 'overall_score' => 'integer'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function categories()
    {
        return $this->hasMany(ProductAuditCategory::class, 'product_audit_id')->orderBy('id');
    }

    public function auditor()
    {
        return $this->belongsTo(SaasUser::class, 'audited_by_saas_user_id');
    }
}
