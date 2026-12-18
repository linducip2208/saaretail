<?php

namespace SaasCore\AuditEngine;

use PDO;

/** Audit trail append-only dengan redaksi field sensitif. */
final class AuditTrail
{
    public function __construct(private readonly PDO $pdo) {}

    public function record(?string $companyId, ?string $userId, string $action, array $detail = [], ?string $ip = null): int
    {
        $safe = $this->redact($detail);
        $stmt = $this->pdo->prepare('INSERT INTO audit_logs (company_id, user_id, action, detail, ip, created_at) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$companyId, $userId, $action, json_encode($safe, JSON_UNESCAPED_SLASHES), $ip, gmdate('Y-m-d H:i:s')]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<int,array<string,mixed>> */
    public function forCompany(string $companyId, int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM audit_logs WHERE company_id = ? ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $companyId);
        $stmt->bindValue(2, max(1, min($limit, 500)), PDO::PARAM_INT);
        $stmt->execute();

        return array_map(function ($row) {
            $row['detail'] = $row['detail'] ? json_decode($row['detail'], true) : null;
            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function redact(array $detail): array
    {
        $sensitive = ['password', 'token', 'secret', 'api_key', 'authorization', 'db_password', 'private_key'];
        foreach ($detail as $key => $value) {
            $lower = strtolower((string) $key);
            $hit = false;
            foreach ($sensitive as $needle) {
                if (str_contains($lower, $needle)) {
                    $hit = true;
                    break;
                }
            }
            if ($hit) {
                $detail[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $detail[$key] = $this->redact($value);
            }
        }

        return $detail;
    }
}
