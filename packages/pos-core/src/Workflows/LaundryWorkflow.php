<?php

namespace SaasCore\PosCore\Workflows;

use RuntimeException;

/** Workflow laundry (produksi + pickup/delivery) + pricing berat/satuan/express/deposit. */
final class LaundryWorkflow
{
    private const STATUSES = [
        'received' => ['washing', 'cancelled'],
        'washing' => ['drying'],
        'drying' => ['ironing'],
        'ironing' => ['packing'],
        'packing' => ['qc'],
        'qc' => ['rewash', 'ready'],
        'rewash' => ['washing'],
        'ready' => ['delivered', 'picked_up'],
        'delivered' => ['paid'],
        'picked_up' => ['paid'],
        'paid' => [],
        'cancelled' => [],
    ];

    public function transition(string $from, string $to): string
    {
        if (! in_array($to, self::STATUSES[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_LAUNDRY_TRANSITION');
        }

        return $to;
    }

    /**
     * @param array<int,array{type:string,price:int,qty:float}> $items
     * @return array{subtotal:int,express:int,total:int,deposit:int,remaining:int}
     */
    public function price(array $items, bool $express = false, int $deposit = 0, int $expressPercent = 50): array
    {
        if ($items === []) {
            throw new \InvalidArgumentException('Item laundry wajib ada.');
        }
        $subtotal = 0;
        foreach ($items as $item) {
            if (! in_array($item['type'] ?? '', ['weight', 'unit', 'package'], true)
                || ($item['price'] ?? -1) < 0 || ($item['qty'] ?? 0) <= 0) {
                throw new \InvalidArgumentException('Item laundry tidak valid.');
            }
            $subtotal += (int) round((float) $item['qty'] * (int) $item['price']);
        }
        $expressFee = $express ? (int) round($subtotal * max(0, $expressPercent) / 100) : 0;
        $total = $subtotal + $expressFee;
        $deposit = max(0, min($deposit, $total));

        return ['subtotal' => $subtotal, 'express' => $expressFee, 'total' => $total,
            'deposit' => $deposit, 'remaining' => $total - $deposit];
    }
}
