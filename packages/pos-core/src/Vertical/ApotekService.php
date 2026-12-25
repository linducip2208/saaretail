<?php

namespace SaasCore\PosCore\Vertical;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SaasCore\PosCore\Workflows\ApotekWorkflow;

/**
 * Layanan domain POS Apotek: batch/expiry, resep, verifikasi farmasis, dan dispensing FEFO.
 */
final class ApotekService
{
    private ApotekWorkflow $workflow;

    public function __construct(private readonly PDO $pdo, ?ApotekWorkflow $workflow = null)
    {
        $this->workflow = $workflow ?? new ApotekWorkflow();
    }

    public function addBatch(int $medicineId, string $batchNumber, string $expiredDate, float $quantity, int $costPrice = 0, ?string $receivedAt = null): int
    {
        if (trim($batchNumber) === '' || $quantity <= 0 || $costPrice < 0) {
            throw new InvalidArgumentException('Batch obat tidak valid.');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiredDate)) {
            throw new InvalidArgumentException('Tanggal kedaluwarsa harus YYYY-MM-DD.');
        }

        return $this->atomic(function () use ($medicineId, $batchNumber, $expiredDate, $quantity, $costPrice, $receivedAt) {
            $stmt = $this->pdo->prepare('SELECT id, quantity FROM medicine_batches WHERE medicine_id = ? AND batch_number = ?');
            $stmt->execute([$medicineId, $batchNumber]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            $now = gmdate('Y-m-d H:i:s');
            if ($existing) {
                $this->pdo->prepare('UPDATE medicine_batches SET quantity = ROUND(quantity + ?, 3), expired_date = ?, updated_at = ? WHERE id = ?')
                    ->execute([$quantity, $expiredDate, $now, (int) $existing['id']]);

                return (int) $existing['id'];
            }
            $this->pdo->prepare(
                'INSERT INTO medicine_batches (medicine_id, batch_number, expired_date, quantity, cost_price, received_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$medicineId, $batchNumber, $expiredDate, $quantity, $costPrice, $receivedAt ?? gmdate('Y-m-d'), $now, $now]);

            return (int) $this->pdo->lastInsertId();
        });
    }

    /**
     * @param array<int,array{medicine_id?:?int,medicine_name:string,dosage?:?string,quantity:float|int,unit_price:int}> $items
     * @return array{prescription_id:int,number:string,total:int,status:string}
     */
    public function createPrescription(
        int $outletId,
        string $patientName,
        ?string $doctorName,
        array $items,
        ?string $patientPhone = null,
        string $number = ''
    ): array {
        if (trim($patientName) === '' || $items === []) {
            throw new InvalidArgumentException('Pasien dan item resep wajib ada.');
        }
        $total = 0;
        foreach ($items as $item) {
            if (trim((string) ($item['medicine_name'] ?? '')) === '' || ($item['quantity'] ?? 0) <= 0 || ($item['unit_price'] ?? -1) < 0) {
                throw new InvalidArgumentException('Item resep tidak valid.');
            }
            $total += (int) round((float) $item['quantity'] * (int) $item['unit_price']);
        }
        $number = $number !== '' ? $number : 'RX-'.gmdate('YmdHis').'-'.random_int(100, 999);

        return $this->atomic(function () use ($outletId, $patientName, $patientPhone, $doctorName, $items, $number, $total) {
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare(
                'INSERT INTO prescriptions (outlet_id, number, patient_name, patient_phone, doctor_name, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$outletId, $number, $patientName, $patientPhone, $doctorName, 'received', $now, $now]);
            $id = (int) $this->pdo->lastInsertId();
            $medicineIds = [];
            foreach ($items as $item) {
                $qty = (float) $item['quantity'];
                $unit = (int) $item['unit_price'];
                $this->pdo->prepare(
                    'INSERT INTO prescription_items (prescription_id, medicine_id, medicine_name, dosage, quantity, unit_price, amount, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $id, $item['medicine_id'] ?? null, (string) $item['medicine_name'], $item['dosage'] ?? null,
                    $qty, $unit, (int) round($qty * $unit), $now, $now,
                ]);
                if (! empty($item['medicine_id'])) {
                    $medicineIds[] = (int) $item['medicine_id'];
                }
            }
            $warnings = $this->interactionWarnings($outletId, array_values(array_unique($medicineIds)));

            return [
                'prescription_id' => $id, 'number' => $number, 'total' => $total, 'status' => 'received',
                'interaction_warnings' => $warnings,
            ];
        });
    }

    public function validatePrescription(int $prescriptionId, string $actorRole, string $actorName): string
    {
        return $this->atomic(function () use ($prescriptionId, $actorRole, $actorName) {
            $row = $this->row('SELECT status, outlet_id FROM prescriptions WHERE id = ?', [$prescriptionId]);
            $next = $this->workflow->transitionPrescription((string) $row['status'], 'validated', $actorRole);
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE prescriptions SET status = ?, validated_by = ?, validated_at = ?, updated_at = ? WHERE id = ?')
                ->execute([$next, $actorName, $now, $now, $prescriptionId]);

            return $next;
        });
    }

    /**
     * Daftar peringatan interaksi obat untuk sekumpulan medicine id di outlet.
     *
     * @param  array<int,int>  $medicineIds
     * @return array<int,array{medicine_a:string,medicine_b:string,severity:string,note:?string}>
     */
    public function interactionWarnings(int $outletId, array $medicineIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $medicineIds), fn ($v) => $v > 0)));
        if (count($ids) < 2) {
            return [];
        }
        if (! $this->tableExists('drug_interactions')) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'SELECT di.severity, di.note, ma.name AS medicine_a, mb.name AS medicine_b
                FROM drug_interactions di
                JOIN medicines ma ON ma.id = di.medicine_a_id
                JOIN medicines mb ON mb.id = di.medicine_b_id
                WHERE di.outlet_id = ? AND di.medicine_a_id IN ('.$placeholders.') AND di.medicine_b_id IN ('.$placeholders.')';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$outletId], $ids, $ids));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $rank = ['major' => 3, 'moderate' => 2, 'minor' => 1];
        usort($rows, fn ($a, $b) => ($rank[$b['severity']] ?? 0) <=> ($rank[$a['severity']] ?? 0));

        return array_map(fn ($r) => [
            'medicine_a' => (string) $r['medicine_a'],
            'medicine_b' => (string) $r['medicine_b'],
            'severity' => (string) $r['severity'],
            'note' => $r['note'] !== null ? (string) $r['note'] : null,
        ], $rows);
    }

    /** Peringatan interaksi untuk resep tersimpan. @return array<int,array<string,mixed>> */
    public function prescriptionWarnings(int $prescriptionId): array
    {
        $stmt = $this->pdo->prepare('SELECT p.outlet_id, pi.medicine_id FROM prescriptions p JOIN prescription_items pi ON pi.prescription_id = p.id WHERE p.id = ?');
        $stmt->execute([$prescriptionId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            return [];
        }
        $outletId = (int) $rows[0]['outlet_id'];
        $ids = array_map(fn ($r) => (int) $r['medicine_id'], $rows);

        return $this->interactionWarnings($outletId, $ids);
    }

    public function addInteraction(int $outletId, int $medicineAId, int $medicineBId, string $severity = 'moderate', ?string $note = null): int
    {
        if ($medicineAId === $medicineBId || $medicineAId < 1 || $medicineBId < 1) {
            throw new InvalidArgumentException('Pasangan interaksi obat tidak valid.');
        }
        if (! in_array($severity, ['minor', 'moderate', 'major'], true)) {
            throw new InvalidArgumentException('Tingkat keparahan interaksi tidak valid.');
        }
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM medicines WHERE outlet_id = ? AND id IN (?, ?)');
        $stmt->execute([$outletId, $medicineAId, $medicineBId]);
        if ((int) $stmt->fetchColumn() < 2) {
            throw new RuntimeException('MEDICINE_NOT_FOUND');
        }
        [$a, $b] = $medicineAId < $medicineBId ? [$medicineAId, $medicineBId] : [$medicineBId, $medicineAId];
        $existing = $this->pdo->prepare('SELECT id FROM drug_interactions WHERE outlet_id = ? AND medicine_a_id = ? AND medicine_b_id = ?');
        $existing->execute([$outletId, $a, $b]);
        $id = $existing->fetchColumn();
        $now = gmdate('Y-m-d H:i:s');
        if ($id) {
            $this->pdo->prepare('UPDATE drug_interactions SET severity = ?, note = ?, updated_at = ? WHERE id = ?')
                ->execute([$severity, $note, $now, (int) $id]);

            return (int) $id;
        }
        $this->pdo->prepare('INSERT INTO drug_interactions (outlet_id, medicine_a_id, medicine_b_id, severity, note, created_at, updated_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$outletId, $a, $b, $severity, $note, $now, $now]);

        return (int) $this->pdo->lastInsertId();
    }

    public function deleteInteraction(int $interactionId): void
    {
        $this->pdo->prepare('DELETE FROM drug_interactions WHERE id = ?')->execute([$interactionId]);
    }

    /** Tandai batch recall (ditarik) agar tidak dipakai FEFO/dispensing. */
    public function recallBatch(int $batchId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan recall wajib diisi.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('UPDATE medicine_batches SET recalled_at = ?, recall_reason = ?, updated_at = ? WHERE id = ?');
        $stmt->execute([$now, trim($reason), $now, $batchId]);
        if ($stmt->rowCount() < 1) {
            throw new RuntimeException('BATCH_NOT_FOUND');
        }
    }

    /** Pulihkan batch dari status recall (boleh dipakai FEFO lagi). */
    public function unrecallBatch(int $batchId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('UPDATE medicine_batches SET recalled_at = NULL, recall_reason = NULL, updated_at = ? WHERE id = ?');
        $stmt->execute([$now, $batchId]);
        if ($stmt->rowCount() < 1) {
            throw new RuntimeException('BATCH_NOT_FOUND');
        }
    }

    private function tableExists(string $table): bool
    {
        try {
            $this->pdo->query('SELECT 1 FROM '.$table.' LIMIT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Dispensing dengan FEFO: batch expired lebih awal dipakai dulu; batch kedaluwarsa dilewati.
     *
     * @return array{prescription_id:int,status:string,allocations:array<int,array{medicine_id:int,batch_number:string,quantity:float,expired_date:string,medicine_name:string}>}
     */
    public function dispense(int $prescriptionId, string $actorRole, string $actorName, string $today): array
    {
        return $this->atomic(function () use ($prescriptionId, $actorRole, $actorName, $today) {
            $prescription = $this->row('SELECT status FROM prescriptions WHERE id = ?', [$prescriptionId]);
            $next = $this->workflow->transitionPrescription((string) $prescription['status'], 'dispensed', $actorRole);
            $stmt = $this->pdo->prepare('SELECT medicine_id, medicine_name, quantity FROM prescription_items WHERE prescription_id = ? ORDER BY id');
            $stmt->execute([$prescriptionId]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($items === []) {
                throw new RuntimeException('PRESCRIPTION_EMPTY');
            }
            $now = gmdate('Y-m-d H:i:s');
            $allocations = [];
            foreach ($items as $item) {
                $medicineId = (int) ($item['medicine_id'] ?? 0);
                if ($medicineId <= 0) {
                    throw new RuntimeException('MEDICINE_REQUIRED');
                }
                $batches = $this->pdo->prepare('SELECT batch_number, quantity, expired_date FROM medicine_batches WHERE medicine_id = ? AND quantity > 0 AND recalled_at IS NULL ORDER BY expired_date ASC, id ASC');
                $batches->execute([$medicineId]);
                $rows = [];
                foreach ($batches->fetchAll(PDO::FETCH_ASSOC) as $b) {
                    $rows[] = [
                        'batch' => (string) $b['batch_number'],
                        'quantity' => (float) $b['quantity'],
                        'expired_date' => (string) $b['expired_date'],
                    ];
                }
                $picked = $this->workflow->fefoAllocation($rows, (float) $item['quantity'], $today);
                foreach ($picked as $alloc) {
                    $upd = $this->pdo->prepare('UPDATE medicine_batches SET quantity = ROUND(quantity - ?, 3), updated_at = ? WHERE medicine_id = ? AND batch_number = ? AND quantity >= ?');
                    $upd->execute([$alloc['quantity'], $now, $medicineId, $alloc['batch'], $alloc['quantity']]);
                    if ($upd->rowCount() < 1) {
                        throw new RuntimeException('BATCH_STOCK_RACE');
                    }
                    $this->pdo->prepare(
                        'INSERT INTO dispensing_logs (prescription_id, medicine_id, medicine_name, batch_number, quantity, actor_name, created_at) VALUES (?,?,?,?,?,?,?)'
                    )->execute([$prescriptionId, $medicineId, (string) $item['medicine_name'], $alloc['batch'], $alloc['quantity'], $actorName, $now]);
                    $allocations[] = [
                        'medicine_id' => $medicineId, 'medicine_name' => (string) $item['medicine_name'],
                        'batch_number' => $alloc['batch'], 'quantity' => (float) $alloc['quantity'],
                        'expired_date' => $alloc['expired_date'],
                    ];
                }
            }
            $this->pdo->prepare('UPDATE prescriptions SET status = ?, dispensed_by = ?, dispensed_at = ?, updated_at = ? WHERE id = ?')
                ->execute([$next, $actorName, $now, $now, $prescriptionId]);

            return ['prescription_id' => $prescriptionId, 'status' => $next, 'allocations' => $allocations];
        });
    }

    /** @return array<int,array<string,mixed>> */
    public function expiringSoon(int $outletId, string $today, int $days = 30): array
    {
        $limit = gmdate('Y-m-d', strtotime($today.' +'.$days.' days'));
        $stmt = $this->pdo->prepare(
            'SELECT b.batch_number, b.expired_date, b.quantity, m.name AS medicine_name, m.sku
             FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id
             WHERE m.outlet_id = ? AND b.quantity > 0 AND b.recalled_at IS NULL AND b.expired_date >= ? AND b.expired_date <= ?
             ORDER BY b.expired_date ASC, b.id ASC'
        );
        $stmt->execute([$outletId, $today, $limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @param array<int,mixed> $params */
    private function row(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (! $row) {
            throw new RuntimeException('NOT_FOUND');
        }

        return $row;
    }

    private function atomic(callable $fn): mixed
    {
        $owner = ! $this->pdo->inTransaction();
        if ($owner) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = $fn();
            if ($owner) {
                $this->pdo->commit();
            }

            return $result;
        } catch (\Throwable $e) {
            if ($owner && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
