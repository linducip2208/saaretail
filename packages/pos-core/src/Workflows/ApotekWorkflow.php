<?php

namespace SaasCore\PosCore\Workflows;

use RuntimeException;

/** Workflow resep apotek dengan validasi farmasis + catatan audit. */
final class ApotekWorkflow
{
    private const PRESCRIPTION = [
        'received' => ['validated', 'rejected'],
        'validated' => ['dispensed', 'cancelled'],
        'dispensed' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    public function transitionPrescription(string $from, string $to, string $actorRole): string
    {
        if (! in_array($to, self::PRESCRIPTION[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_PRESCRIPTION_TRANSITION');
        }
        // Validasi/dispensing wajib oleh farmasis/apoteker (server-side role).
        if (in_array($to, ['validated', 'dispensed', 'rejected'], true) && ! in_array($actorRole, ['pharmacist', 'apoteker'], true)) {
            throw new RuntimeException('PHARMACIST_REQUIRED');
        }

        return $to;
    }

    /** @param array<int,array{batch:string,quantity:float,expired_date:string}> $batches */
    public function fefoAllocation(array $batches, float $needed, string $today): array
    {
        if ($needed <= 0) {
            throw new \InvalidArgumentException('Kebutuhan obat harus > 0.');
        }
        usort($batches, fn ($a, $b) => strcmp($a['expired_date'], $b['expired_date']));
        $remaining = $needed;
        $allocations = [];
        foreach ($batches as $batch) {
            if ($batch['expired_date'] < $today || $batch['quantity'] <= 0) {
                continue;
            }
            $take = min($remaining, (float) $batch['quantity']);
            if ($take > 0) {
                $allocations[] = ['batch' => $batch['batch'], 'quantity' => $take, 'expired_date' => $batch['expired_date']];
                $remaining -= $take;
            }
            if ($remaining <= 1e-6) {
                break;
            }
        }
        if ($remaining > 1e-6) {
            throw new RuntimeException('STOCK_INSUFFICIENT');
        }

        return $allocations;
    }

    /** @param array<int,array{batch:string,quantity:float,expired_date:string}> $batches */
    public function expiringSoon(array $batches, string $today, int $days = 30): array
    {
        $limit = gmdate('Y-m-d', strtotime($today.' +'.$days.' days'));

        return array_values(array_filter($batches, fn ($b) => $b['quantity'] > 0 && $b['expired_date'] >= $today && $b['expired_date'] <= $limit));
    }
}
