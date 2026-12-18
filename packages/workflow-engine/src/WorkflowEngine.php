<?php

namespace SaasCore\WorkflowEngine;

use PDO;
use RuntimeException;

/** Workflow engine generik: transisi tervalidasi, riwayat append-only, audit actor. */
final class WorkflowEngine
{
    public function __construct(private readonly PDO $pdo, private readonly array $transitions) {}

    public function transition(string $entityType, string $entityId, string $from, string $to, string $actor, ?string $note = null): array
    {
        $allowed = $this->transitions[$entityType][$from] ?? [];
        if (! in_array($to, $allowed, true)) {
            throw new RuntimeException('INVALID_TRANSITION: '.$entityType.':'.$from.'->'.$to);
        }
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('INSERT INTO workflow_history (entity_type, entity_id, from_status, to_status, actor, note, created_at) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$entityType, $entityId, $from, $to, $actor, $note, gmdate('Y-m-d H:i:s')]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return ['history_id' => $id, 'entity_type' => $entityType, 'entity_id' => $entityId, 'from' => $from, 'to' => $to];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function history(string $entityType, string $entityId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM workflow_history WHERE entity_type=? AND entity_id=? ORDER BY id ASC');
        $stmt->execute([$entityType, $entityId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
