<?php

namespace SaasCore\PosCore\Workflows;

use RuntimeException;

/** Workflow work order bengkel + kalkulasi estimasi jasa/sparepart + approval. */
final class BengkelWorkflow
{
    private const STATUSES = [
        'draft' => ['estimated', 'cancelled'],
        'estimated' => ['approved', 'rejected', 'cancelled'],
        'approved' => ['in_progress', 'cancelled'],
        'in_progress' => ['qc', 'cancelled'],
        'qc' => ['rework', 'completed'],
        'rework' => ['in_progress', 'cancelled'],
        'completed' => ['invoiced'],
        'invoiced' => ['paid'],
        'paid' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    public function transition(string $from, string $to): string
    {
        if (! in_array($to, self::STATUSES[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_WORK_ORDER_TRANSITION');
        }

        return $to;
    }

    /**
     * @param array<int,array{name:string,price:int,qty:int}> $labor
     * @param array<int,array{name:string,price:int,qty:int}> $parts
     * @return array{labor:int,parts:int,subtotal:int,discount:int,tax:int,total:int}
     */
    public function estimate(array $labor, array $parts, int $discount = 0, int $taxPercent = 11): array
    {
        $sum = function (array $lines): int {
            $total = 0;
            foreach ($lines as $line) {
                if (($line['price'] ?? -1) < 0 || ($line['qty'] ?? 0) < 1) {
                    throw new \InvalidArgumentException('Baris estimasi tidak valid.');
                }
                $total += (int) $line['price'] * (int) $line['qty'];
            }

            return $total;
        };
        $laborTotal = $sum($labor);
        $partsTotal = $sum($parts);
        $subtotal = $laborTotal + $partsTotal;
        $discount = max(0, min($discount, $subtotal));
        $tax = (int) floor(($subtotal - $discount) * max(0, $taxPercent) / 100);

        return ['labor' => $laborTotal, 'parts' => $partsTotal, 'subtotal' => $subtotal,
            'discount' => $discount, 'tax' => $tax, 'total' => $subtotal - $discount + $tax];
    }
}
