<?php

namespace SaasCore\Permissions;

/**
 * Matriks permission role + pengecekan branch-scoped (server-side).
 */
final class PermissionMatrix
{
    /** @var array<string, array<int, string>> */
    private array $roles;

    public function __construct(array $roles = [])
    {
        foreach ($roles as $role => $permissions) {
            $this->roles[$role] = array_values(array_unique(array_map('strval', $permissions)));
        }
    }

    public static function retailDefaults(): self
    {
        return new self([
            'owner' => ['*'],
            'admin' => ['product.manage', 'purchase.manage', 'sales.manage', 'inventory.manage', 'report.view', 'user.manage'],
            'manager' => ['product.view', 'purchase.manage', 'sales.manage', 'inventory.manage', 'report.view'],
            'cashier' => ['sales.manage', 'product.view', 'shift.manage'],
            'warehouse' => ['product.manage', 'purchase.manage', 'inventory.manage', 'report.view'],
            'auditor' => ['report.view', 'audit.view'],
        ]);
    }

    public function can(string $role, string $permission, array $userPermissions = []): bool
    {
        $granted = array_merge($this->roles[$role] ?? [], $userPermissions);
        if (in_array('*', $granted, true)) {
            return true;
        }
        if (in_array($permission, $granted, true)) {
            return true;
        }
        // wildcard domain: "sales.*" mengizinkan "sales.manage"
        $domain = explode('.', $permission)[0];
        return in_array($domain.'.*', $granted, true);
    }

    public function assertBranch(int $requestedBranchId, array $allowedBranchIds, ?int $contextBranchId): void
    {
        if ($contextBranchId !== null && $requestedBranchId !== $contextBranchId) {
            throw new \RuntimeException('BRANCH_FORBIDDEN');
        }
        if ($allowedBranchIds !== [] && ! in_array($requestedBranchId, $allowedBranchIds, true)) {
            throw new \RuntimeException('BRANCH_FORBIDDEN');
        }
    }
}
