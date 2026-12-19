<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\AnalyticsEngine\MetricsCalculator;
use SaasCore\CmsEngine\CmsWorkflow;

class AnalyticsAndCmsEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/analytics-engine/src/MetricsCalculator.php';
        require_once dirname(__DIR__, 2).'/packages/cms-engine/src/CmsWorkflow.php';
    }

    public function test_saas_metrics_mrr_arr_churn_arpa_ltv_retention(): void
    {
        $m = new MetricsCalculator();
        $snap = $m->snapshot([
            ['status' => 'active', 'mrr' => 100000],
            ['status' => 'active', 'mrr' => 250000],
            ['status' => 'trial', 'mrr' => 0],
            ['status' => 'active', 'mrr' => 250000],
            ['status' => 'cancelled', 'mrr' => 0],
        ]);
        $this->assertSame(600000, $snap['mrr']);
        $this->assertSame(7200000, $snap['arr']);
        $this->assertSame(3, $snap['active']);
        $this->assertSame(1, $snap['trial']);
        $this->assertSame(1, $snap['churned']);
        $this->assertSame(25.0, $snap['churn_rate']);
        $this->assertSame(200000, $snap['arpa']);
        $this->assertSame(1500000, $m->averageLtv([
            ['revenue' => 100000, 'tenure_months' => 10],
            ['revenue' => 200000, 'tenure_months' => 10],
        ]));
        $this->assertSame(60.0, $m->retentionRate(['active', 'trial', 'active', 'cancelled', 'expired']));
        $this->assertSame(0, $m->averageLtv([]));
    }

    public function test_cms_workflow_role_guard_publish_schedule_and_safe_rollback(): void
    {
        $w = new CmsWorkflow();
        $this->assertSame('review', $w->transition('draft', 'review', 'author', 'u1', 'Draft konten'));
        try {
            $w->transition('review', 'approved', 'author', 'u1', 'Draft konten');
            $this->fail('Author tidak boleh approve.');
        } catch (\RuntimeException $e) {
            $this->assertSame('CMS_ROLE_FORBIDDEN', $e->getMessage());
        }
        $this->assertSame('approved', $w->transition('review', 'approved', 'editor', 'u2', 'Draft konten'));
        $this->assertSame('scheduled', $w->transition('approved', 'scheduled', 'editor', 'u2', 'Draft konten'));
        $this->assertSame('published', $w->transition('scheduled', 'published', 'admin', 'u3', 'Konten final'));
        $this->assertSame('archived', $w->transition('published', 'archived', 'admin', 'u3', 'Konten final'));

        $this->assertCount(5, $w->revisions());
        $restored = $w->rollback(1, 'editor', 'u4');
        $this->assertSame('Draft konten', $restored);
        $this->assertCount(6, $w->revisions());
        $this->assertSame('draft', $w->revisions()[5]['status']);
        $this->expectExceptionMessage('CMS_CONTENT_EMPTY');
        $w->transition('approved', 'published', 'editor', 'u5', '   ');
    }
}
