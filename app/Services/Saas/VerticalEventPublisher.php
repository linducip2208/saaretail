<?php

namespace App\Services\Saas;

use App\Models\Saas\EventInbox;
use Illuminate\Support\Facades\Log;
use PDO;

/**
 * Menerbitkan event domain dari transaksi 4 aplikasi vertikal host
 * ke Event Bus SAAS CORE (ledger konsolidasi + outbox webhook).
 */
class VerticalEventPublisher
{
    public function __construct(private ProductEventPublisher $publisher) {}

    public function restoPaid(PDO $pdo, int $orderId): ?EventInbox
    {
        return $this->safe('pos-resto', 'resto.order.completed', function () use ($pdo, $orderId) {
            $row = $this->row($pdo, 'SELECT * FROM resto_orders WHERE id = ?', [$orderId]);
            if (! $row) {
                return null;
            }

            return $this->publisher->emit('resto.order.completed', [
                'order_id' => (string) $row['id'],
                'order_number' => (string) $row['number'],
                'outlet_id' => (string) $row['outlet_id'],
                'currency' => 'IDR',
                'occurred_at' => (string) ($row['closed_at'] ?: now()->toDateTimeString()),
                'gross_sales' => (float) $row['subtotal'],
                'discounts' => (float) $row['discount'],
                'tax' => (float) $row['tax'],
                'service_charge' => (float) $row['service_charge'],
                'cash_collected' => (float) $row['paid_total'],
            ], 'pos-resto', 'order:'.$row['id']);
        });
    }

    public function bengkelInvoiced(PDO $pdo, int $workOrderId): ?EventInbox
    {
        return $this->safe('pos-bengkel', 'workshop.service.invoiced', function () use ($pdo, $workOrderId) {
            $row = $this->row($pdo, 'SELECT * FROM work_orders WHERE id = ?', [$workOrderId]);
            if (! $row) {
                return null;
            }
            $cogsRow = $this->row($pdo, 'SELECT COALESCE(SUM(woi.quantity * sp.cost_price), 0) AS cogs
                FROM work_order_items woi
                LEFT JOIN spare_parts sp ON sp.id = woi.spare_part_id
                WHERE woi.work_order_id = ? AND woi.item_type = ?', [$workOrderId, 'part']);
            $total = (float) ($row['approved_total'] ?: $row['estimated_total']);

            return $this->publisher->emit('workshop.service.invoiced', [
                'work_order_id' => (string) $row['id'],
                'work_order_number' => (string) $row['number'],
                'outlet_id' => (string) $row['branch_id'],
                'currency' => 'IDR',
                'occurred_at' => (string) ($row['completed_at'] ?: now()->toDateTimeString()),
                'gross_sales' => $total,
                'discounts' => 0,
                'cogs' => (float) ($cogsRow['cogs'] ?? 0),
                'cash_collected' => 0,
                'receivable' => $total,
            ], 'pos-bengkel', 'work_order:'.$row['id']);
        });
    }

    public function laundryCompleted(PDO $pdo, int $orderId): ?EventInbox
    {
        return $this->safe('pos-laundry', 'laundry.order.completed', function () use ($pdo, $orderId) {
            $row = $this->row($pdo, 'SELECT * FROM laundry_orders WHERE id = ?', [$orderId]);
            if (! $row) {
                return null;
            }
            $total = (float) $row['total'];
            $remaining = (float) $row['remaining'];

            return $this->publisher->emit('laundry.order.completed', [
                'order_id' => (string) $row['id'],
                'order_number' => (string) $row['number'],
                'outlet_id' => (string) $row['outlet_id'],
                'currency' => 'IDR',
                'occurred_at' => now()->toDateTimeString(),
                'gross_sales' => $total,
                'discounts' => 0,
                'cash_collected' => max(0, $total - $remaining),
                'receivable' => max(0, $remaining),
            ], 'pos-laundry', 'order:'.$row['id']);
        });
    }

    public function apotekDispensed(PDO $pdo, int $prescriptionId): ?EventInbox
    {
        return $this->safe('pos-apotek', 'pharmacy.sale.dispensed', function () use ($pdo, $prescriptionId) {
            $row = $this->row($pdo, 'SELECT * FROM prescriptions WHERE id = ?', [$prescriptionId]);
            if (! $row) {
                return null;
            }
            $totalRow = $this->row($pdo, 'SELECT COALESCE(SUM(amount), 0) AS total, COALESCE(SUM(quantity * unit_price), 0) AS gross
                FROM prescription_items WHERE prescription_id = ?', [$prescriptionId]);
            $cogsRow = $this->row($pdo, 'SELECT COALESCE(SUM(dl.quantity * mb.cost_price), 0) AS cogs
                FROM dispensing_logs dl
                LEFT JOIN medicine_batches mb ON mb.medicine_id = dl.medicine_id AND mb.batch_number = dl.batch_number
                WHERE dl.prescription_id = ?', [$prescriptionId]);
            $total = (float) (($totalRow['total'] ?? 0) ?: ($totalRow['gross'] ?? 0));

            return $this->publisher->emit('pharmacy.sale.dispensed', [
                'prescription_id' => (string) $row['id'],
                'prescription_number' => (string) $row['number'],
                'outlet_id' => (string) $row['outlet_id'],
                'currency' => 'IDR',
                'occurred_at' => (string) ($row['dispensed_at'] ?: now()->toDateTimeString()),
                'gross_sales' => $total,
                'discounts' => 0,
                'cogs' => (float) ($cogsRow['cogs'] ?? 0),
                'cash_collected' => $total,
            ], 'pos-apotek', 'prescription:'.$row['id']);
        });
    }

    /** @param array<int,mixed> $params */
    private function row(PDO $pdo, string $sql, array $params = []): array|false
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** @param callable():?EventInbox $callback */
    private function safe(string $product, string $eventType, callable $callback): ?EventInbox
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            Log::warning('Vertical event emit gagal: '.$product.' '.$eventType, ['error' => $e->getMessage()]);

            return null;
        }
    }
}
