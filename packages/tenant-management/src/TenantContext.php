<?php

namespace SaasCore\TenantManagement;

/**
 * Konteks tenant/product/branch immutable — selalu dibentuk server-side dari
 * autentikasi, bukan dari input client. Kontrak dipakai lintas aplikasi monorepo.
 */
final class TenantContext
{
    public function __construct(
        public readonly string $companyId,
        public readonly string $productSlug,
        public readonly ?string $databaseName,
        public readonly ?int $branchId = null,
    ) {
        if (! preg_match('/^[a-z0-9_-]{2,60}$/', $productSlug)) {
            throw new \InvalidArgumentException('Slug produk tidak valid.');
        }
        if ($databaseName !== null && ! preg_match('/^[A-Za-z0-9_]{2,64}$/', $databaseName)) {
            throw new \InvalidArgumentException('Nama database tenant tidak valid.');
        }
    }

    public function assertBranchAccessible(int $requestedBranchId, array $allowedBranchIds): void
    {
        if ($this->branchId !== null && $this->branchId !== $requestedBranchId) {
            throw new \RuntimeException('BRANCH_FORBIDDEN');
        }
        if ($allowedBranchIds !== [] && ! in_array($requestedBranchId, $allowedBranchIds, true)) {
            throw new \RuntimeException('BRANCH_FORBIDDEN');
        }
    }

    public function cachePrefix(): string
    {
        return 'company:'.$this->companyId.':product:'.$this->productSlug.':branch:'.($this->branchId ?? 'all').':';
    }

    public function storagePrefix(): string
    {
        return 'company/'.$this->companyId.'/'.$this->productSlug.'/';
    }

    public function toArray(): array
    {
        return [
            'company_id' => $this->companyId,
            'product_slug' => $this->productSlug,
            'database_name' => $this->databaseName,
            'branch_id' => $this->branchId,
        ];
    }
}
