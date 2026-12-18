<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\ControlPlane\BillingEngine;
use SaasCore\ControlPlane\TenantProvisioner;
use SaasCore\TenantManagement\TenantContext;

class ControlPlaneFoundationTest extends TestCase
{
    private \PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/apps/saas-core/src/ControlPlane/TenantProvisioner.php';
        require_once dirname(__DIR__, 2).'/apps/saas-core/src/ControlPlane/BillingEngine.php';
        require_once dirname(__DIR__, 2).'/packages/tenant-management/src/TenantContext.php';
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        foreach ([
            'CREATE TABLE companies (id TEXT PRIMARY KEY, company_name TEXT)',
            'CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id TEXT, number TEXT, currency TEXT, total INTEGER, status TEXT DEFAULT "pending", paid_at TEXT)',
            'CREATE TABLE order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, plan_id INTEGER)',
            'CREATE TABLE payments (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, provider TEXT, reference TEXT, idempotency_key TEXT, amount INTEGER, currency TEXT, status TEXT, verified_at TEXT, UNIQUE(provider, reference))',
            'CREATE TABLE subscriptions (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id TEXT, product_id INTEGER, plan_id INTEGER, billing_cycle TEXT, status TEXT, current_period_ends_at TEXT)',
            'CREATE TABLE tenant_databases (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id TEXT, product_id INTEGER, database_name TEXT UNIQUE, database_host TEXT, database_port INTEGER, username_enc TEXT, password_enc TEXT, status TEXT, health_status TEXT, provisioned_at TEXT, last_health_check_at TEXT, last_error TEXT)',
            'CREATE TABLE provisioning_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_database_id INTEGER, step TEXT, status TEXT, detail TEXT)',
        ] as $sql) {
            $this->pdo->exec($sql);
        }
    }

    public function test_paid_webhook_activates_subscription_and_provisions_idempotently(): void
    {
        $this->pdo->exec("INSERT INTO companies VALUES ('company-a','PT A')");
        $this->pdo->exec("INSERT INTO orders (company_id,number,currency,total) VALUES ('company-a','INV-001','IDR',150000)");
        $this->pdo->exec('INSERT INTO order_items (order_id,product_id,plan_id) VALUES (1,1,10)');
        $runs = [];
        $runner = function (string $db) use (&$runs) { $runs[] = $db; };
        $roll = [];
        $rollback = function (string $db) use (&$roll) { $roll[] = $db; };

        $prov = new TenantProvisioner($this->pdo);
        $billing = new BillingEngine($this->pdo, $prov);
        $first = $billing->handlePaymentCallback('midtrans', 'TRX-1', 'idem-1', 1, 150000, 'IDR', 'paid', $runner, $rollback);
        $this->assertFalse($first['duplicate']);
        $this->assertSame('active', $first['provisioning_status']);
        $this->assertSame(1, $first['subscription_id']);
        $this->assertCount(1, $runs);

        // Duplicate callback: tidak membuat payment/subscription/provisioning baru.
        $dup = $billing->handlePaymentCallback('midtrans', 'TRX-1', 'idem-1', 1, 150000, 'IDR', 'paid');
        $this->assertTrue($dup['duplicate']);
        $this->assertCount(1, $runs);
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM subscriptions')->fetchColumn());
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM tenant_databases')->fetchColumn());

        // Provision ulang idempotent: tidak menjalankan runner lagi.
        $again = $prov->provision('company-a', 1, $runner, $rollback);
        $this->assertSame('active', $again['status']);
        $this->assertCount(1, $runs);
    }

    public function test_failed_or_mismatched_payment_does_not_activate_or_provision(): void
    {
        $this->pdo->exec("INSERT INTO companies VALUES ('company-a','PT A')");
        $this->pdo->exec("INSERT INTO orders (company_id,number,currency,total) VALUES ('company-a','INV-002','IDR',200000)");
        $this->pdo->exec('INSERT INTO order_items (order_id,product_id,plan_id) VALUES (1,2,20)');
        $runs = 0;
        $runner = function () use (&$runs) { $runs++; };
        $billing = new BillingEngine($this->pdo, new TenantProvisioner($this->pdo));

        $failed = $billing->handlePaymentCallback('midtrans', 'TRX-2', 'idem-2', 1, 200000, 'IDR', 'failed');
        $this->assertSame('failed', $failed['order_status']);
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM subscriptions')->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM tenant_databases')->fetchColumn());

        try {
            $billing->handlePaymentCallback('midtrans', 'TRX-3', 'idem-3', 1, 150000, 'IDR', 'paid');
            $this->fail('Nominal mismatch harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('PAYMENT_MISMATCH', $e->getMessage());
        }
        $this->assertSame(0, $runs);
        $this->assertSame('failed', $this->pdo->query('SELECT status FROM orders WHERE id=1')->fetchColumn());
    }

    public function test_provision_failure_rolls_back_and_can_be_retried(): void
    {
        $this->pdo->exec("INSERT INTO companies VALUES ('company-b','PT B')");
        $prov = new TenantProvisioner($this->pdo);
        $rolled = null;
        $fail = function (string $db) { throw new \RuntimeException('migration failed'); };
        $rollback = function (string $db) use (&$rolled) { $rolled = $db; };
        $result = $prov->provision('company-b', 3, $fail, $rollback);
        $this->assertSame('failed', $result['status']);
        $this->assertFalse($result['migrated']);
        $this->assertSame($result['database_name'], $rolled);
        $row = $this->pdo->query("SELECT status, health_status FROM tenant_databases WHERE company_id='company-b'")->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('failed', $row['status']);
        $this->assertSame('error', $row['health_status']);

        // Retry memakai record/database_name yang sama dan dapat sukses.
        $retry = $prov->provision('company-b', 3, function () {});
        $this->assertSame('active', $retry['status']);
        $this->assertSame($result['database_name'], $retry['database_name']);
        $this->assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM tenant_databases WHERE company_id='company-b'")->fetchColumn());

        $ctx = new TenantContext('company-b', 'pos-retail', $retry['database_name'], 1);
        $this->assertStringContainsString('company-b', $ctx->cachePrefix());
    }
}
