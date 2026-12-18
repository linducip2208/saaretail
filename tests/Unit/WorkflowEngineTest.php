<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\WorkflowEngine\WorkflowEngine;

class WorkflowEngineTest extends TestCase
{
    private \PDO $pdo;
    private WorkflowEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/workflow-engine/src/WorkflowEngine.php';
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE workflow_history (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT, entity_id TEXT, from_status TEXT, to_status TEXT, actor TEXT, note TEXT, created_at TEXT)');
        $this->engine = new WorkflowEngine($this->pdo, [
            'purchase_request' => ['draft' => ['submitted', 'cancelled'], 'submitted' => ['approved', 'rejected'], 'approved' => ['ordered'], 'ordered' => [], 'rejected' => [], 'cancelled' => []],
            'support_ticket' => ['open' => ['in_progress', 'closed'], 'in_progress' => ['resolved', 'escalated'], 'resolved' => ['closed'], 'closed' => [], 'escalated' => ['resolved']],
        ]);
    }

    public function test_valid_transition_appends_history_and_invalid_is_rejected(): void
    {
        $r = $this->engine->transition('purchase_request', 'PR-1', 'draft', 'submitted', 'user-1', 'kirim approval');
        $this->assertSame('submitted', $r['to']);
        $this->engine->transition('purchase_request', 'PR-1', 'submitted', 'approved', 'manager-1');
        $this->engine->transition('purchase_request', 'PR-1', 'approved', 'ordered', 'purchasing-1');

        $hist = $this->engine->history('purchase_request', 'PR-1');
        $this->assertCount(3, $hist);
        $this->assertSame('draft', $hist[0]['from_status']);
        $this->assertSame('approved', $hist[1]['to_status']);
        $this->assertSame('manager-1', $hist[1]['actor']);
        $this->assertSame('kirim approval', $hist[0]['note']);

        $this->expectExceptionMessage('INVALID_TRANSITION');
        $this->engine->transition('purchase_request', 'PR-1', 'ordered', 'draft', 'user-1');
    }

    public function test_invalid_entity_or_from_state_rejected_without_history_row(): void
    {
        foreach ([['unknown', 'draft', 'submitted'], ['support_ticket', 'closed', 'open']] as [$type, $from, $to]) {
            try {
                $this->engine->transition($type, 'X-1', $from, $to, 'u');
                $this->fail('Transisi invalid harus ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('INVALID_TRANSITION', $e->getMessage());
            }
        }
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM workflow_history')->fetchColumn());
        $this->assertCount(0, $this->engine->history('support_ticket', 'X-1'));
    }
}
