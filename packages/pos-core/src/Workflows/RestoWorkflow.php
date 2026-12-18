<?php

namespace SaasCore\PosCore\Workflows;

use RuntimeException;

/** Workflow order restoran + kitchen ticket + split bill/service charge/tax. */
final class RestoWorkflow
{
    private const ORDER = [
        'open' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['served'],
        'served' => ['paid'],
        'paid' => [],
        'cancelled' => [],
    ];

    private const KITCHEN = [
        'queued' => ['firing', 'cancelled'],
        'firing' => ['preparing', 'cancelled'],
        'preparing' => ['ready'],
        'ready' => ['served'],
        'served' => [],
        'cancelled' => [],
    ];

    public function transitionOrder(string $from, string $to): string
    {
        if (! in_array($to, self::ORDER[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_ORDER_TRANSITION');
        }

        return $to;
    }

    public function transitionKitchen(string $from, string $to): string
    {
        if (! in_array($to, self::KITCHEN[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_KITCHEN_TRANSITION');
        }

        return $to;
    }

    /**
     * @param array<int,array{name:string,price:int,qty:int}> $items
     * @return array{subtotal:int,service_charge:int,tax:int,total:int,per_guest:int}
     */
    public function bill(array $items, int $serviceChargePercent = 5, int $taxPercent = 10, int $guests = 1): array
    {
        if ($items === [] || $guests < 1) {
            throw new \InvalidArgumentException('Item dan jumlah tamu wajib valid.');
        }
        $subtotal = 0;
        foreach ($items as $item) {
            if (($item['price'] ?? -1) < 0 || ($item['qty'] ?? 0) < 1) {
                throw new \InvalidArgumentException('Item bill tidak valid.');
            }
            $subtotal += (int) $item['price'] * (int) $item['qty'];
        }
        $service = (int) floor($subtotal * max(0, $serviceChargePercent) / 100);
        $tax = (int) floor(($subtotal + $service) * max(0, $taxPercent) / 100);
        $total = $subtotal + $service + $tax;

        return ['subtotal' => $subtotal, 'service_charge' => $service, 'tax' => $tax,
            'total' => $total, 'per_guest' => (int) ceil($total / $guests)];
    }

    /** @param array<int,int> $paymentsNominal */
    public function splitRemaining(int $total, array $paymentsNominal): int
    {
        $paid = array_sum(array_map('intval', $paymentsNominal));
        if ($paid > $total) {
            throw new RuntimeException('OVERPAYMENT');
        }

        return $total - $paid;
    }
}
