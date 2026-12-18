<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\PosCore\Workflows\ApotekWorkflow;
use SaasCore\PosCore\Workflows\BengkelWorkflow;
use SaasCore\PosCore\Workflows\LaundryWorkflow;
use SaasCore\PosCore\Workflows\RestoWorkflow;

class PosWorkflowsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['StateMachine', 'RestoWorkflow', 'BengkelWorkflow', 'LaundryWorkflow', 'ApotekWorkflow'] as $f) {
            require_once dirname(__DIR__, 2).'/packages/pos-core/src/Workflows/'.$f.'.php';
        }
    }

    public function test_resto_workflow_bill_split_and_invalid_transition(): void
    {
        $w = new RestoWorkflow();
        $this->assertSame('preparing', $w->transitionOrder('confirmed', 'preparing'));
        $this->assertSame('ready', $w->transitionKitchen('preparing', 'ready'));
        $bill = $w->bill([['name' => 'Nasi Goreng', 'price' => 25000, 'qty' => 2], ['name' => 'Es Teh', 'price' => 8000, 'qty' => 2]], 5, 10, 2);
        // subtotal 66000; service 3300; tax 10% = 6930; total 76230; per guest 38115.
        $this->assertSame(66000, $bill['subtotal']);
        $this->assertSame(3300, $bill['service_charge']);
        $this->assertSame(6930, $bill['tax']);
        $this->assertSame(76230, $bill['total']);
        $this->assertSame(38115, $bill['per_guest']);
        $this->assertSame(31230, $w->splitRemaining($bill['total'], [45000]));
        $this->expectExceptionMessage('INVALID_ORDER_TRANSITION');
        $w->transitionOrder('paid', 'preparing');
    }

    public function test_bengkel_workflow_estimate_and_rework_loop(): void
    {
        $w = new BengkelWorkflow();
        $this->assertSame('approved', $w->transition('estimated', 'approved'));
        $this->assertSame('in_progress', $w->transition('approved', 'in_progress'));
        $this->assertSame('rework', $w->transition('qc', 'rework'));
        $this->assertSame('in_progress', $w->transition('rework', 'in_progress'));
        $est = $w->estimate(
            [['name' => 'Jasa servis', 'price' => 150000, 'qty' => 1]],
            [['name' => 'Oli', 'price' => 75000, 'qty' => 2]],
            20000, 11
        );
        // subtotal 300000, diskon 20000 => 280000, tax 30800, total 310800.
        $this->assertSame(300000, $est['subtotal']);
        $this->assertSame(30800, $est['tax']);
        $this->assertSame(310800, $est['total']);
        $this->expectExceptionMessage('INVALID_WORK_ORDER_TRANSITION');
        $w->transition('paid', 'in_progress');
    }

    public function test_laundry_workflow_pricing_deposit_and_rewash(): void
    {
        $w = new LaundryWorkflow();
        $price = $w->price([
            ['type' => 'weight', 'price' => 7000, 'qty' => 3.5],
            ['type' => 'package', 'price' => 25000, 'qty' => 1],
        ], true, 20000, 50);
        // subtotal 24500+25000=49500; express 50%=24750; total 74250; deposit 20000; remaining 54250.
        $this->assertSame(49500, $price['subtotal']);
        $this->assertSame(24750, $price['express']);
        $this->assertSame(74250, $price['total']);
        $this->assertSame(54250, $price['remaining']);
        $this->assertSame('rewash', $w->transition('qc', 'rewash'));
        $this->assertSame('washing', $w->transition('rewash', 'washing'));
        $this->assertSame('picked_up', $w->transition('ready', 'picked_up'));
        $this->expectExceptionMessage('INVALID_LAUNDRY_TRANSITION');
        $w->transition('received', 'ready');
    }

    public function test_apotek_workflow_pharmacist_guard_fefo_and_expiry(): void
    {
        $w = new ApotekWorkflow();
        $this->assertSame('validated', $w->transitionPrescription('received', 'validated', 'pharmacist'));
        try {
            $w->transitionPrescription('received', 'validated', 'cashier');
            $this->fail('Kasir tidak boleh validasi resep.');
        } catch (\RuntimeException $e) {
            $this->assertSame('PHARMACIST_REQUIRED', $e->getMessage());
        }
        $batches = [
            ['batch' => 'B2', 'quantity' => 10, 'expired_date' => '2027-06-01'],
            ['batch' => 'B1', 'quantity' => 5, 'expired_date' => '2026-12-25'],
            ['batch' => 'B-EXP', 'quantity' => 7, 'expired_date' => '2026-01-01'],
            ['batch' => 'B3', 'quantity' => 20, 'expired_date' => '2027-01-15'],
        ];
        $alloc = $w->fefoAllocation($batches, 8, '2026-12-19');
        $this->assertSame('B1', $alloc[0]['batch']);
        $this->assertSame(5.0, $alloc[0]['quantity']);
        $this->assertSame('B3', $alloc[1]['batch']);
        $this->assertSame(3.0, $alloc[1]['quantity']);
        $soon = $w->expiringSoon($batches, '2026-12-19', 30);
        $this->assertCount(2, $soon);
        $this->assertSame('B1', $soon[0]['batch']);
        $this->assertSame('B3', $soon[1]['batch']);
        $this->expectExceptionMessage('STOCK_INSUFFICIENT');
        $w->fefoAllocation([$batches[0]], 99, '2026-12-19');
    }
}
