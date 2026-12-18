<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\Permissions\PermissionMatrix;
use SaasCore\SharedAuth\SessionClaims;
use SaasCore\Subscription\PlanLimits;

class MonorepoGovernanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/permissions/src/PermissionMatrix.php';
        require_once dirname(__DIR__, 2).'/packages/subscription/src/PlanLimits.php';
        require_once dirname(__DIR__, 2).'/packages/shared-auth/src/SessionClaims.php';
    }

    public function test_permission_matrix_role_wildcard_and_branch_scope(): void
    {
        $m = PermissionMatrix::retailDefaults();
        $this->assertTrue($m->can('owner', 'anything.delete'));
        $this->assertTrue($m->can('cashier', 'sales.manage'));
        $this->assertFalse($m->can('cashier', 'purchase.manage'));
        $this->assertTrue($m->can('custom', 'inventory.adjust', ['inventory.*']));
        $m->assertBranch(2, [1, 2], 2);
        $this->expectException(\RuntimeException::class);
        $m->assertBranch(3, [1, 2], 2);
    }

    public function test_plan_limits_soft_hard_unlimited_and_overage(): void
    {
        $limits = new PlanLimits(['transactions' => 1000, 'storage_mb' => null], ['reports.advanced' => true]);
        $this->assertTrue($limits->allowed('reports.advanced'));
        $this->assertFalse($limits->allowed('api.keys'));
        $soft = $limits->evaluate('transactions', 800, 500);
        $this->assertSame('soft', $soft['status']);
        $this->assertSame(0, $soft['overage_units']);
        $hard = $limits->evaluate('transactions', 1200, 500);
        $this->assertSame('hard', $hard['status']);
        $this->assertSame(200, $hard['overage_units']);
        $this->assertSame(100000, $hard['overage_cost']);
        $this->assertSame('unlimited', $limits->evaluate('storage_mb', 9999)['status']);
    }

    public function test_session_claims_signed_token_expiry_and_branch(): void
    {
        $now = 1_700_000_000;
        $token = SessionClaims::sign([
            'company_id' => 'company-a', 'user_id' => 'user-1', 'role' => 'manager',
            'branch_ids' => [1, 2], 'iat' => $now, 'exp' => $now + 3600,
            'products' => ['pos-retail' => ['plan' => 'pro']],
        ], 'secret-monorepo');
        $claims = SessionClaims::verify($token, 'secret-monorepo', $now + 60);
        $this->assertSame('company-a', $claims->companyId);
        $this->assertSame('manager', $claims->role);
        $this->assertTrue($claims->canBranch(2));
        $this->assertFalse($claims->canBranch(3));

        try {
            SessionClaims::verify($token, 'wrong-secret', $now + 60);
            $this->fail('Signature salah harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('TOKEN_SIGNATURE_INVALID', $e->getMessage());
        }
        $this->expectExceptionMessage('TOKEN_EXPIRED');
        SessionClaims::verify($token, 'secret-monorepo', $now + 7200);
    }
}
