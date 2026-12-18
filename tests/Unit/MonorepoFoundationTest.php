<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\Billing\Money;
use SaasCore\IntegrationSdk\EventEnvelope;
use SaasCore\Reporting\ReportResult;
use SaasCore\TenantManagement\TenantContext;

class MonorepoFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/tenant-management/src/TenantContext.php';
        require_once dirname(__DIR__, 2).'/packages/billing/src/Money.php';
        require_once dirname(__DIR__, 2).'/packages/integration-sdk/src/EventEnvelope.php';
        require_once dirname(__DIR__, 2).'/packages/reporting/src/ReportResult.php';
    }

    public function test_tenant_context_enforces_identifier_branch_and_prefix_isolation(): void
    {
        $ctx = new TenantContext('company-a', 'pos-retail', 'c_company_a_retail', 2);
        $this->assertSame('c_company_a_retail', $ctx->toArray()['database_name']);
        $this->assertStringStartsWith('company:company-a:product:pos-retail:branch:2:', $ctx->cachePrefix());
        $this->assertSame('company/company-a/pos-retail/', $ctx->storagePrefix());
        $ctx->assertBranchAccessible(2, [2, 3]);
        $this->expectException(\RuntimeException::class);
        $ctx->assertBranchAccessible(3, [2, 3]);
    }

    public function test_tenant_context_rejects_invalid_database_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TenantContext('company-a', 'pos-retail', 'bad; DROP DATABASE x');
    }

    public function test_money_uses_integer_minor_units_and_rejects_mixed_currency(): void
    {
        $price = Money::fromMajor('125000.50');
        $this->assertSame(12500050, $price->minor);
        $this->assertSame('125000.50', $price->major());
        $tax = $price->percentage(1100); // 11%
        $this->assertSame(1375006, $tax->minor);
        $this->assertSame(13875056, $price->add($tax)->minor);
        $this->expectException(\InvalidArgumentException::class);
        $price->add(new Money(100, 'USD'));
    }

    public function test_event_envelope_signs_and_verifies_raw_payload(): void
    {
        $event = EventEnvelope::create('order.completed', 'company-a', 'pos-retail', ['total' => 15000]);
        $raw = $event->toJson();
        $sig = EventEnvelope::signRaw($raw, 'secret-test');
        $this->assertTrue(EventEnvelope::verifyRaw($raw, $sig, 'secret-test'));
        $this->assertFalse(EventEnvelope::verifyRaw($raw, $sig, 'wrong-secret'));
        $this->assertFalse(EventEnvelope::verifyRaw($raw, '', 'secret-test'));
    }

    public function test_report_result_csv_has_bom_and_formula_injection_guard(): void
    {
        $report = new ReportResult('sales', 'Sales Report', ['Produk', 'Nilai'], [
            ['=HYPERLINK("http://evil")', 1000],
            ['Teh Manis', 2500],
        ], [1], ['Total' => 3500]);
        $csv = $report->toCsv();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('Teh Manis', $csv);
        $this->assertSame(2, $report->rowCount());
    }
}
