<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\EntitlementEngine\EntitlementResolver;

class EntitlementEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/entitlement-engine/src/EntitlementResolver.php';
    }

    public function test_limits_addon_bonus_and_unlimited(): void
    {
        $r = new EntitlementResolver(
            ['max_outlets' => 1, 'max_users' => 3, 'max_products' => null],
            ['reports.advanced' => false, 'multi_branch' => true],
            [['key' => 'max_outlets', 'value' => 2], ['key' => 'max_users', 'value' => 2]],
            [['key' => 'reports.advanced', 'enabled' => true]]
        );
        $this->assertSame(3, $r->limit('max_outlets'));
        $this->assertSame(5, $r->limit('max_users'));
        $this->assertNull($r->limit('max_products'));
        $this->assertTrue($r->feature('multi_branch'));
        $this->assertTrue($r->feature('reports.advanced'));
        $this->assertFalse($r->feature('api.access'));
    }

    public function test_trial_expiry_active_period_and_grace_then_expired(): void
    {
        $r = new EntitlementResolver();
        $now = new \DateTimeImmutable('2026-12-19 10:00:00');
        $this->assertFalse($r->subscriptionState('trial', null, null, '2026-12-18 23:59:59', $now)['active']);
        $this->assertSame('TRIAL_EXPIRED', $r->subscriptionState('trial', null, null, '2026-12-18 23:59:59', $now)['reason']);
        $this->assertTrue($r->subscriptionState('trial', null, null, '2026-12-20 00:00:00', $now)['active']);
        $this->assertTrue($r->subscriptionState('active', '2026-12-31 00:00:00', null, null, $now)['active']);
        $grace = $r->subscriptionState('past_due', '2026-12-18 00:00:00', '2026-12-22 00:00:00', null, $now);
        $this->assertTrue($grace['active']);
        $this->assertSame('grace', $grace['state']);
        $expired = $r->subscriptionState('past_due', '2026-12-10 00:00:00', '2026-12-18 00:00:00', null, $now);
        $this->assertFalse($expired['active']);
        $this->assertSame('PERIOD_EXPIRED', $expired['reason']);
        $this->assertFalse($r->subscriptionState('suspended', null, null, null, $now)['active']);
    }
}
