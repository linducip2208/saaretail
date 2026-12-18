<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\AuditEngine\AuditTrail;
use SaasCore\DocumentEngine\DocumentSequence;
use SaasCore\NotificationEngine\NotificationDispatcher;

class SharedEnginesTest extends TestCase
{
    private \PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['audit-engine/src/AuditTrail', 'document-engine/src/DocumentSequence', 'notification-engine/src/NotificationDispatcher'] as $f) {
            require_once dirname(__DIR__, 2).'/packages/'.$f.'.php';
        }
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id TEXT, user_id TEXT, action TEXT, detail TEXT, ip TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE document_sequences (scope TEXT, doc_type TEXT, year INTEGER, last_number INTEGER, PRIMARY KEY(scope, doc_type, year))');
        $this->pdo->exec('CREATE TABLE notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id TEXT, channel TEXT, recipient TEXT, body TEXT, status TEXT, error TEXT, created_at TEXT)');
    }

    public function test_audit_trail_append_only_redacts_secrets_and_scopes_company(): void
    {
        $trail = new AuditTrail($this->pdo);
        $trail->record('company-a', 'u1', 'payment.verified', [
            'amount' => 150000, 'password' => 'secret123', 'nested' => ['api_key' => 'abc', 'order' => 'INV-1'], 'token' => 'tok',
        ], '127.0.0.1');
        $trail->record('company-b', 'u2', 'login', ['ip' => '10.0.0.1']);
        $rows = $trail->forCompany('company-a');
        $this->assertCount(1, $rows);
        $this->assertSame('payment.verified', $rows[0]['action']);
        $this->assertSame('[REDACTED]', $rows[0]['detail']['password']);
        $this->assertSame('[REDACTED]', $rows[0]['detail']['token']);
        $this->assertSame('[REDACTED]', $rows[0]['detail']['nested']['api_key']);
        $this->assertSame(150000, $rows[0]['detail']['amount']);
        $this->assertStringNotContainsString('secret123', json_encode($rows));
        $this->assertCount(1, $trail->forCompany('company-b'));
    }

    public function test_document_sequence_is_sequential_per_scope_type_year(): void
    {
        $seq = new DocumentSequence($this->pdo);
        $this->assertSame('INV/2026/0001', $seq->next('company-a-retail', 'invoice', 'INV', 2026));
        $this->assertSame('INV/2026/0002', $seq->next('company-a-retail', 'invoice', 'INV', 2026));
        $this->assertSame('INV/2027/0001', $seq->next('company-a-retail', 'invoice', 'INV', 2027));
        $this->assertSame('INV/2026/0001', $seq->next('company-b-retail', 'invoice', 'INV', 2026));
        $this->expectException(\InvalidArgumentException::class);
        $seq->next('bad scope!', 'invoice', 'INV', 2026);
    }

    public function test_notification_dispatcher_validates_channel_renders_template_and_logs_failure(): void
    {
        $sent = [];
        $dispatcher = new NotificationDispatcher($this->pdo, [
            'email' => function ($to, $body) use (&$sent) { $sent[] = [$to, $body]; },
            'whatsapp' => function () { throw new \RuntimeException('gateway down'); },
        ]);
        $ok = $dispatcher->dispatch('company-a', 'email', 'Halo {{name}}, invoice {{invoice}} lunas.', 'owner@a.test', ['name' => 'Budi', 'invoice' => 'INV-001']);
        $this->assertSame('sent', $ok['status']);
        $this->assertSame('Halo Budi, invoice INV-001 lunas.', $ok['body']);
        $this->assertSame('owner@a.test', $sent[0][0]);

        $fail = $dispatcher->dispatch('company-a', 'whatsapp', 'Pengingat {{x}}', '08123', ['x' => 'bayar']);
        $this->assertSame('failed', $fail['status']);
        $this->assertSame('gateway down', $fail['error']);
        $queued = $dispatcher->dispatch('company-a', 'in_app', 'Notif', 'u1', []);
        $this->assertSame('queued', $queued['status']);
        $this->assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn());
        $this->expectExceptionMessage('CHANNEL_UNSUPPORTED');
        $dispatcher->dispatch('company-a', 'fax', 'x', 'y');
    }
}
