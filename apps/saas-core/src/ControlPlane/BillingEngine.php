<?php

namespace SaasCore\ControlPlane;

use PDO;
use RuntimeException;

/**
 * Inti billing/control-plane: verifikasi pembayaran idempotent -> aktivasi langganan
 * -> jadwalkan provisioning. Framework-agnostic (PDO) agar dapat dipakai apps/saas-core.
 */
final class BillingEngine
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly TenantProvisioner $provisioner,
    ) {}

    /**
     * @return array{duplicate:bool, payment_id:int, order_status:string, subscription_id:?int, provisioning_status:?string}
     */
    public function handlePaymentCallback(
        string $provider,
        string $reference,
        string $idempotencyKey,
        int $orderId,
        int $amount,
        string $currency,
        string $status,
        ?callable $provisionRunner = null,
        ?callable $provisionRollback = null,
    ): array {
        $this->pdo->beginTransaction();
        try {
            $exists = $this->pdo->prepare('SELECT id FROM payments WHERE provider = ? AND reference = ?');
            $exists->execute([$provider, $reference]);
            $existingId = $exists->fetchColumn();
            if ($existingId !== false) {
                $this->pdo->rollBack();

                return ['duplicate' => true, 'payment_id' => (int) $existingId, 'order_status' => $this->orderStatus($orderId), 'subscription_id' => null, 'provisioning_status' => null];
            }

            $orderStmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (! $order) {
                throw new RuntimeException('ORDER_NOT_FOUND');
            }
            if ((int) $order['total'] !== $amount || strtoupper($order['currency']) !== strtoupper($currency)) {
                throw new RuntimeException('PAYMENT_MISMATCH');
            }

            $insert = $this->pdo->prepare('INSERT INTO payments (order_id, provider, reference, idempotency_key, amount, currency, status, verified_at) VALUES (?,?,?,?,?,?,?,?)');
            $insert->execute([$orderId, $provider, $reference, $idempotencyKey, $amount, strtoupper($currency), $status, $status === 'paid' ? gmdate('Y-m-d H:i:s') : null]);
            $paymentId = (int) $this->pdo->lastInsertId();

            if ($status !== 'paid') {
                $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute(['failed', $orderId]);
                $this->pdo->commit();

                return ['duplicate' => false, 'payment_id' => $paymentId, 'order_status' => 'failed', 'subscription_id' => null, 'provisioning_status' => null];
            }

            $this->pdo->prepare('UPDATE orders SET status = ?, paid_at = ? WHERE id = ?')->execute(['paid', gmdate('Y-m-d H:i:s'), $orderId]);
            $itemStmt = $this->pdo->prepare('SELECT product_id, plan_id FROM order_items WHERE order_id = ? LIMIT 1');
            $itemStmt->execute([$orderId]);
            $item = $itemStmt->fetch(PDO::FETCH_ASSOC) ?: ['product_id' => 0, 'plan_id' => 0];

            $subId = $this->ensureSubscription((string) $order['company_id'], (int) $item['product_id'], (int) $item['plan_id']);
            $this->pdo->commit();
            $prov = $this->provisioner->provision((string) $order['company_id'], (int) $item['product_id'], $provisionRunner, $provisionRollback);

            return ['duplicate' => false, 'payment_id' => $paymentId, 'order_status' => 'paid', 'subscription_id' => $subId, 'provisioning_status' => $prov['status']];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function ensureSubscription(string $companyId, int $productId, int $planId): int
    {
        $find = $this->pdo->prepare('SELECT id FROM subscriptions WHERE company_id = ? AND product_id = ?');
        $find->execute([$companyId, $productId]);
        $id = $find->fetchColumn();
        if ($id !== false) {
            $this->pdo->prepare("UPDATE subscriptions SET plan_id = ?, status = 'active', current_period_ends_at = ? WHERE id = ?")
                ->execute([$planId, gmdate('Y-m-d H:i:s', strtotime('+1 month')), $id]);

            return (int) $id;
        }
        $this->pdo->prepare("INSERT INTO subscriptions (company_id, product_id, plan_id, billing_cycle, status, current_period_ends_at) VALUES (?,?,?,?,'active',?)")
            ->execute([$companyId, $productId, $planId, 'monthly', gmdate('Y-m-d H:i:s', strtotime('+1 month'))]);

        return (int) $this->pdo->lastInsertId();
    }

    private function orderStatus(int $orderId): string
    {
        $stmt = $this->pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);

        return (string) ($stmt->fetchColumn() ?: 'unknown');
    }
}
