<?php

namespace SaasCore\ControlPlane;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Provisioning engine idempotent: create registry -> DB -> migrate -> seed -> health -> active.
 * Callback $runner menjalankan langkah nyata (MySQL create/migrate/seed) dan mengembalikan
 * nama database; melempar exception bila gagal. Rollback callback dipanggil pada kegagalan.
 */
final class TenantProvisioner
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param callable(string $databaseName):void $runner
     * @param callable(string $databaseName):void|null $rollback
     * @return array{status:string, database_name:string, migrated:bool, logs:array<int,string>}
     */
    public function provision(string $companyId, int $productId, ?callable $runner = null, ?callable $rollback = null): array
    {
        $find = $this->pdo->prepare('SELECT * FROM tenant_databases WHERE company_id = ? AND product_id = ?');
        $find->execute([$companyId, $productId]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        if ($existing && $existing['status'] === 'active') {
            return ['status' => 'active', 'database_name' => $existing['database_name'], 'migrated' => true, 'logs' => ['already_active']];
        }

        $slug = preg_replace('/[^a-z0-9]/', '', strtolower($companyId));
        $databaseName = $existing['database_name'] ?? 'c_'.substr($slug, 0, 24).'_p'.$productId.'_'.substr(bin2hex(random_bytes(3)), 0, 6);
        if (! preg_match('/^c_[a-z0-9_]{2,60}$/', $databaseName)) {
            throw new RuntimeException('INVALID_DATABASE_NAME');
        }

        $logs = [];
        if (! $existing) {
            $this->pdo->prepare("INSERT INTO tenant_databases (company_id, product_id, database_name, database_host, database_port, username_enc, password_enc, status, health_status) VALUES (?,?,?,?,?,?,?,'pending','unknown')")
                ->execute([$companyId, $productId, $databaseName, '127.0.0.1', 3306, 'enc', 'enc']);
            $dbId = (int) $this->pdo->lastInsertId();
        } else {
            $dbId = (int) $existing['id'];
            $this->pdo->prepare("UPDATE tenant_databases SET status = 'provisioning', last_error = NULL WHERE id = ?")->execute([$dbId]);
        }

        $log = function (string $step, string $status, string $detail = '') use (&$logs, $dbId): void {
            $logs[] = $step.':'.$status;
            $this->pdo->prepare('INSERT INTO provisioning_logs (tenant_database_id, step, status, detail) VALUES (?,?,?,?)')
                ->execute([$dbId, $step, $status, $detail]);
        };

        try {
            $this->pdo->beginTransaction();
            $log('create_database', 'started');
            if ($runner !== null) {
                $runner($databaseName);
            }
            $log('migrate_seed_health', 'ok');
            $this->pdo->prepare("UPDATE tenant_databases SET status = 'active', health_status = 'ok', provisioned_at = ?, last_health_check_at = ? WHERE id = ?")
                ->execute([gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s'), $dbId]);
            $log('activate', 'ok');
            $this->pdo->commit();

            return ['status' => 'active', 'database_name' => $databaseName, 'migrated' => true, 'logs' => $logs];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->pdo->prepare("UPDATE tenant_databases SET status = 'failed', health_status = 'error', last_error = ? WHERE id = ?")
                ->execute([substr($e->getMessage(), 0, 500), $dbId]);
            $log('failed', 'failed', substr($e->getMessage(), 0, 200));
            if ($rollback !== null) {
                try {
                    $rollback($databaseName);
                    $log('rollback', 'ok');
                } catch (Throwable $re) {
                    $log('rollback', 'failed', substr($re->getMessage(), 0, 200));
                }
            }

            return ['status' => 'failed', 'database_name' => $databaseName, 'migrated' => false, 'logs' => $logs];
        }
    }
}
