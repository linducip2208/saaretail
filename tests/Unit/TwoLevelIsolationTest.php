<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\Permissions\PermissionMatrix;
use SaasCore\SharedAuth\SessionClaims;
use SaasCore\TenantManagement\TenantContext;

class TwoLevelIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/tenant-management/src/TenantContext.php';
        require_once dirname(__DIR__, 2).'/packages/permissions/src/PermissionMatrix.php';
        require_once dirname(__DIR__, 2).'/packages/shared-auth/src/SessionClaims.php';
    }

    public function test_two_products_same_company_use_distinct_db_cache_storage_namespaces(): void
    {
        $aRetail = new TenantContext('company-a', 'pos-retail', 'retail_tenant_a', 1);
        $aResto = new TenantContext('company-a', 'pos-resto', 'resto_tenant_a', 1);
        $bRetail = new TenantContext('company-b', 'pos-retail', 'retail_tenant_b', 1);

        $this->assertNotSame($aRetail->databaseName, $aResto->databaseName);
        $this->assertNotSame($aRetail->cachePrefix(), $aResto->cachePrefix());
        $this->assertNotSame($aRetail->storagePrefix(), $aResto->storagePrefix());
        $this->assertNotSame($aRetail->cachePrefix(), $bRetail->cachePrefix());
        $this->assertNotSame($aRetail->storagePrefix(), $bRetail->storagePrefix());
        $this->assertSame('company-a', $aRetail->companyId);
    }

    public function test_branch_isolation_and_product_scoped_session_claims(): void
    {
        $m = PermissionMatrix::retailDefaults();
        $this->assertTrue($m->can('manager', 'inventory.manage'));
        $this->assertFalse($m->can('cashier', 'inventory.manage'));
        $this->assertTrue($m->can('cashier', 'sales.manage'));
        $m->assertBranch(1, [1], 1);
        try {
            $m->assertBranch(2, [1], 1);
            $this->fail('Outlet B harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('BRANCH_FORBIDDEN', $e->getMessage());
        }

        $now = time();
        $tokenA = SessionClaims::sign([
            'company_id' => 'company-a', 'user_id' => 'u1', 'role' => 'owner',
            'branch_ids' => [1], 'iat' => $now, 'exp' => $now + 3600,
            'products' => ['pos-retail' => ['plan' => 'starter'], 'pos-resto' => ['plan' => 'pro']],
        ], 'isolation-secret');
        $claims = SessionClaims::verify($tokenA, 'isolation-secret', $now);
        $this->assertTrue($claims->canBranch(1));
        $this->assertFalse($claims->canBranch(2));
        $this->assertSame(['pos-retail', 'pos-resto'], array_keys($claims->products));

        // Token company B tidak bisa dipalsukan/dipakai untuk company A.
        $this->expectExceptionMessage('TOKEN_SIGNATURE_INVALID');
        SessionClaims::verify($tokenA.'x', 'isolation-secret', $now);
    }

    public function test_tenant_context_never_accepts_invalid_database_identifier(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TenantContext('company-a', 'pos-retail', 'retail_tenant_a; DROP DATABASE retail_tenant_b');
    }
}
