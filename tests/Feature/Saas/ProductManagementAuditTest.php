<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductAudit;
use App\Models\Saas\ProductAuditCategory;
use App\Models\Saas\ProductVersion;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Services\Saas\ApplicationAuditService;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Product Management & Application Audit Dashboard (SAAS CORE v1.3).
 */
class ProductManagementAuditTest extends SaasTestCase
{
    private function staff(string $roleSlug, string $email): SaasUser
    {
        $role = SaasRole::where('slug', $roleSlug)->firstOrFail();

        return SaasUser::create([
            'name' => ucfirst($roleSlug),
            'email' => $email,
            'password' => 'password123',
            'saas_role_id' => $role->getKey(),
            'active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function fakeGitHubRepo(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/repos/acme/resto/git/trees/')) {
                $paths = [
                    ['path' => 'artisan', 'type' => 'blob'],
                    ['path' => 'composer.json', 'type' => 'blob'],
                    ['path' => 'package.json', 'type' => 'blob'],
                    ['path' => 'phpunit.xml', 'type' => 'blob'],
                    ['path' => 'routes/api.php', 'type' => 'blob'],
                    ['path' => 'app/Http/Controllers/Api/V1/OrderController.php', 'type' => 'blob'],
                    ['path' => 'app/Http/Controllers/PosController.php', 'type' => 'blob'],
                    ['path' => 'app/Services/CheckoutService.php', 'type' => 'blob'],
                    ['path' => 'app/Http/Middleware/RequirePair.php', 'type' => 'blob'],
                    ['path' => 'database/migrations/2026_01_01_create_outlets_table.php', 'type' => 'blob'],
                    ['path' => 'tests/Feature/OrderTest.php', 'type' => 'blob'],
                    ['path' => 'tests/Feature/PaymentTest.php', 'type' => 'blob'],
                    ['path' => 'tests/Browser/qa.js', 'type' => 'blob'],
                    ['path' => 'DEPLOYMENT.md', 'type' => 'blob'],
                    ['path' => '.env.example', 'type' => 'blob'],
                    ['path' => 'README.md', 'type' => 'blob'],
                ];
                return Http::response(['tree' => $paths], 200);
            }
            if (str_contains($url, '/repos/acme/resto/commits/')) {
                return Http::response([
                    'sha' => 'abcdef1234567890abcdef1234567890abcdef12',
                    'commit' => ['message' => "Initial commit\n\ndetail", 'author' => ['date' => '2026-12-01T10:00:00Z']],
                ], 200);
            }
            if (str_contains($url, '/repos/acme/resto/releases')) {
                return Http::response([['tag_name' => 'v1.2.3', 'name' => 'v1.2.3', 'published_at' => '2026-12-01T10:00:00Z']], 200);
            }
            if (str_contains($url, '/repos/acme/resto/tags')) {
                return Http::response([['name' => 'v1.2.3']], 200);
            }
            if (str_contains($url, '/repos/acme/resto/languages')) {
                return Http::response(['PHP' => 12345], 200);
            }
            if (str_contains($url, '/repos/acme/resto/contents/composer.json')) {
                $json = json_encode(['name' => 'acme/resto', 'require' => ['php' => '^8.3', 'laravel/framework' => '^13.8', 'laravel/sanctum' => '^4.0']]);
                return Http::response(['type' => 'file', 'content' => base64_encode($json)], 200);
            }
            if (str_contains($url, '/repos/acme/resto/contents/package.json')) {
                $json = json_encode(['devDependencies' => ['tailwindcss' => '^4.0', 'vite' => '^8.0', 'playwright' => '^1.0'], 'dependencies' => ['alpinejs' => '^3.0']]);
                return Http::response(['type' => 'file', 'content' => base64_encode($json)], 200);
            }
            if (str_contains($url, '/repos/acme/resto/contents/phpunit.xml')) {
                return Http::response(['type' => 'file', 'content' => base64_encode('<phpunit/>')], 200);
            }
            if (preg_match('#/repos/acme/resto/contents/#', $url)) {
                return Http::response(['message' => 'Not Found'], 404);
            }
            if (preg_match('#/repos/acme/resto$#', $url)) {
                return Http::response([
                    'full_name' => 'acme/resto', 'html_url' => 'https://github.com/acme/resto', 'private' => false,
                    'default_branch' => 'main', 'language' => 'PHP', 'description' => 'POS Resto',
                    'pushed_at' => '2026-12-01T10:00:00Z', 'open_issues_count' => 0,
                ], 200);
            }
            if (str_contains($url, '/repos/acme/private-repo')) {
                return Http::response(['message' => 'Not Found'], 404);
            }
            return Http::response(['message' => 'unexpected '.$url], 404);
        });
    }

    // ── Registry 6 produk ──────────────────────────────────────────────

    public function test_six_products_registered_with_repository_and_companion_metadata(): void
    {
        app(ProductRegistryService::class)->ensureDefaults();
        // 6 produk resmi + 1 repository terkait (SAARetail) sampai keputusan final.
        $this->assertSame(13, Product::count());
        $expected = [
            'saas-core' => ['SAASCORE', 'SAAS CORE'],
            'pos-retail' => ['POSRETAIL', 'POS Retail'],
            'saaretail' => ['SAARETAIL', 'SAARetail'],
            'pos-resto' => ['POSRESTO', 'POS RestO'],
            'pos-bengkel' => ['POSBENGKEL', 'POS Bengkel'],
            'pos-laundry' => ['POSLAUNDRY', 'POS Laundry'],
            'pos-apotek' => ['POSAPOTEK', 'POS Apotek'],
        ];
        foreach ($expected as $slug => [$code, $name]) {
            $p = Product::where('slug', $slug)->firstOrFail();
            $this->assertSame($code, $p->product_code, "kode $slug");
            $this->assertSame($name, $p->name, "nama $slug");
            $this->assertNotEmpty($p->repository_url, "repo $slug");
        }
        $core = Product::where('slug', 'saas-core')->firstOrFail();
        $this->assertTrue($core->is_platform);
        $this->assertFalse($core->is_tenant_product);
        $this->assertSame('integrated', $core->integration_status);
        $this->assertSame('https://github.com/linducip2208/saaretail', $core->repository_url);

        // Repository correction: POS Retail utama = posretail, bukan saaretail.
        $retail = Product::where('slug', 'pos-retail')->firstOrFail();
        $this->assertSame('https://github.com/linducip2208/posretail', $retail->repository_url);
        $this->assertTrue($retail->is_tenant_product);
        $this->assertFalse($retail->is_related_repository);
        $saaretail = Product::where('slug', 'saaretail')->firstOrFail();
        $this->assertSame('https://github.com/linducip2208/saaretail', $saaretail->repository_url);
        $this->assertTrue($saaretail->is_related_repository);
        $this->assertFalse($saaretail->is_tenant_product);
        $this->assertSame($retail->getKey(), (int) $saaretail->related_to_product_id);
        $this->assertSame('saas_evolution_candidate', $saaretail->relation_type);
        $this->assertNotEmpty($saaretail->relation_notes);

        $this->assertSame('https://github.com/linducip2208/posresto', Product::where('slug', 'pos-resto')->value('repository_url'));
        $this->assertSame('https://github.com/linducip2208/bengkel', Product::where('slug', 'pos-bengkel')->value('repository_url'));
        $this->assertSame('https://github.com/linducip2208/laundrypro', Product::where('slug', 'pos-laundry')->value('repository_url'));
        $this->assertSame('private', Product::where('slug', 'pos-laundry')->value('repository_visibility'));
        $this->assertSame('https://github.com/linducip2208/apotik', Product::where('slug', 'pos-apotek')->value('repository_url'));
        $this->assertSame('https://github.com/linducip2208/posretailflutter', $retail->flutter_repo_url);
        $this->assertSame('https://github.com/linducip2208/posrestoflutter', Product::where('slug', 'pos-resto')->value('flutter_repo_url'));
        $this->assertSame('https://github.com/linducip2208/bengkelflutter', Product::where('slug', 'pos-bengkel')->value('flutter_repo_url'));
        $this->assertSame('https://github.com/linducip2208/laundrypro-flutter', Product::where('slug', 'pos-laundry')->value('flutter_repo_url'));

        // SAAS CORE & SAARetail (terkait) bukan produk tenant POS.
        $available = app(ProductRegistryService::class)->availableProducts();
        $this->assertCount(5, $available);
        $this->assertFalse($available->contains('slug', 'saas-core'));
        $this->assertFalse($available->contains('slug', 'saaretail'));
        $this->assertTrue($available->contains('slug', 'pos-retail'));
        // Rencana aplikasi lain terdaftar di registry tetapi belum dapat diaktifkan.
        foreach (['goerp', 'multivendor', 'topup', 'hospital', 'message', 'jodohku'] as $plannedSlug) {
            $planned = Product::where('slug', $plannedSlug)->firstOrFail();
            $this->assertSame('draft', $planned->status);
            $this->assertSame('not_integrated', $planned->integration_status);
            $this->assertFalse($planned->is_tenant_product);
            $this->assertFalse($available->contains('slug', $plannedSlug));
        }
    }

    public function test_saas_core_cannot_be_activated_as_tenant_product(): void
    {
        $tenant = $this->makeTenant('toko_plat');
        app(ProductRegistryService::class)->ensureDefaults();
        $this->expectException(ValidationException::class);
        app(ProductRegistryService::class)->activate($tenant->fresh(), 'saas-core', 'manual');
    }

    // ── Halaman product management ─────────────────────────────────────

    public function test_dashboard_list_and_detail_pages_render(): void
    {
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();

        $this->actingAs($super, 'saas')->get('/saas/products')->assertOk()
            ->assertSee('Product Management', false)
            ->assertSee('SAAS CORE', false)
            ->assertSee('SAARetail', false)
            ->assertSee('POS Retail', false)
            ->assertSee('POS RestO', false)
            ->assertSee('PLATFORM INDUK', false)
            ->assertSee('REPOSITORY TERKAIT', false);
        $this->actingAs($super, 'saas')->get('/saas/products/list')->assertOk()->assertSee('Daftar Produk', false);
        $this->actingAs($super, 'saas')->get('/saas/products/list?q=Resto')->assertOk()
            ->assertSee('POS RestO', false)->assertDontSee('POS Apotek', false);
        $this->actingAs($super, 'saas')->get('/saas/products/list?type=platform')->assertOk()
            ->assertSee('SAAS CORE', false)->assertDontSee('SAARetail', false);
        $this->actingAs($super, 'saas')->get('/saas/products/list?type=related')->assertOk()
            ->assertSee('SAARetail', false)->assertDontSee('POS Apotek', false);

        $product = Product::where('slug', 'pos-retail')->firstOrFail();
        $this->actingAs($super, 'saas')->get(route('saas.products.show', $product->getKey()))->assertOk()
            ->assertSee('Ringkasan', false)
            ->assertSee('Repository Management', false)
            ->assertSee('Product Version', false)
            ->assertSee('Integration Status', false)
            ->assertSee('Audit History', false)
            ->assertSee('https://github.com/linducip2208/posretail', false)
            ->assertSee('Repository terkait', false);
    }

    public function test_product_versions_integration_update_and_audit_log(): void
    {
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-resto')->firstOrFail();

        $this->actingAs($super, 'saas')->post(route('saas.products.versions.store', $product->getKey()), [
            'version' => '1.2.0', 'release_channel' => 'stable', 'status' => 'published',
            'min_core_version' => '1.0.0', 'notes' => 'Rilis fitur KDS',
        ])->assertSessionHas('success');
        $this->assertTrue(ProductVersion::where('product_id', $product->getKey())->where('version', '1.2.0')->exists());

        $this->actingAs($super, 'saas')->post(route('saas.products.integration', $product->getKey()), [
            'integration_status' => 'in_progress', 'integration_notes' => 'Sedang integrasi API Core',
            'development_status' => 'stable', 'production_status' => 'ready',
        ])->assertSessionHas('success');
        $product->refresh();
        $this->assertSame('in_progress', $product->integration_status);
        $this->assertSame('Sedang integrasi API Core', $product->integration_notes);
        $this->assertSame('ready', $product->production_status);
        $this->assertTrue(\App\Models\Saas\SaasAuditLog::where('action', 'product.integration_updated')->exists());
        $this->assertTrue(\App\Models\Saas\SaasAuditLog::where('action', 'product.version_saved')->exists());
    }

    // ── Audit manual & evidence ────────────────────────────────────────

    public function test_manual_audit_requires_evidence_and_computes_score_from_scored_categories(): void
    {
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-bengkel')->firstOrFail();

        // Skor tanpa bukti ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.audits.store'), [
            'product_id' => $product->getKey(),
            'categories' => [
                'architecture_code_quality' => ['score' => 90, 'evidence' => ''],
            ],
        ])->assertSessionHasErrors('categories.architecture_code_quality.evidence');

        // Simpan audit valid: 2 kategori berskor, sisanya NOT AUDITED.
        $payload = [
            'product_id' => $product->getKey(),
            'title' => 'Audit Manual Bengkel',
            'summary' => 'Audit awal berbasis bukti file & test.',
            'categories' => [
                'architecture_code_quality' => [
                    'score' => 90, 'findings' => 'Struktur Laravel rapi', 'recommendations' => 'Tambah CI',
                    'evidence' => 'composer.json; app/Services',
                ],
                'automated_testing' => [
                    'score' => 70, 'findings' => '117 file test ada', 'recommendations' => 'Jalankan suite',
                    'evidence' => 'tests/ (117 file)',
                ],
            ],
        ];
        $res = $this->actingAs($super, 'saas')->post(route('saas.audits.store'), $payload);
        $audit = ProductAudit::where('product_id', $product->getKey())->latest('id')->firstOrFail();
        $res->assertRedirect(route('saas.audits.show', $audit->getKey()));
        $this->assertSame(80, $audit->overall_score);
        $this->assertSame('pass', $audit->overall_status);
        $this->assertSame(13, $audit->categories()->count());
        $this->assertSame(11, $audit->categories()->where('status', 'not_audited')->whereNull('score')->count());
        $this->assertSame('pass', $audit->categories()->where('category_key', 'architecture_code_quality')->value('status'));
        $this->assertSame('warning', $audit->categories()->where('category_key', 'automated_testing')->value('status'));
        $this->assertNotNull($product->fresh()->last_audit_at);

        $this->actingAs($super, 'saas')->get(route('saas.audits.show', $audit->getKey()))->assertOk()
            ->assertSee('Audit Manual Bengkel', false)->assertSee('80/100', false)->assertSee('NOT AUDITED', false);
        $this->actingAs($super, 'saas')->get('/saas/audits')->assertOk()->assertSee('Audit Manual Bengkel', false);
        $this->actingAs($super, 'saas')->get('/saas/products')->assertOk()->assertSee('80/100', false);
        $this->actingAs($super, 'saas')->get(route('saas.products.show', $product->getKey()))->assertOk()
            ->assertSee('80/100', false)->assertSee('Audit Manual Bengkel', false);
    }

    public function test_audit_all_not_audited_has_null_score(): void
    {
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-apotek')->firstOrFail();
        $audit = app(ApplicationAuditService::class)->record($product, [], ['title' => 'Belum diaudit']);
        $this->assertNull($audit->overall_score);
        $this->assertSame('not_audited', $audit->overall_status);
        $this->assertSame(13, $audit->categories()->where('status', 'not_audited')->count());
    }

    // ── Repository sync & repository audit via fake GitHub ─────────────

    public function test_github_sync_and_repository_audit_use_actual_tree_evidence(): void
    {
        $this->fakeGitHubRepo();
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-resto')->firstOrFail();
        $product->update(['repository_url' => 'https://github.com/acme/resto']);

        $this->actingAs($super, 'saas')->post(route('saas.products.sync', $product->getKey()))
            ->assertSessionHas('success');
        $product->refresh();
        $this->assertSame('accessible', $product->repository_status);
        $this->assertSame('main', $product->repository_default_branch);
        $this->assertSame('abcdef1234567890abcdef1234567890abcdef12', $product->repository_last_commit_sha);
        $this->assertSame('Initial commit', $product->repository_last_commit_message);
        $this->assertSame('v1.2.3', $product->repository_latest_release);
        $this->assertStringContainsString('Laravel 13.8', (string) $product->framework);
        $this->assertSame(1, $product->repositorySyncs()->count());
        $this->assertSame(2, (int) $product->repository_meta['summary']['tests_count']);

        // Audit repository memakai tree nyata (fake GitHub).
        $this->actingAs($super, 'saas')->post(route('saas.products.audit.run', $product->getKey()))
            ->assertSessionHas('success');
        $audit = ProductAudit::where('product_id', $product->getKey())->latest('id')->firstOrFail();
        $this->assertSame('repository', $audit->audit_type);
        $this->assertSame('abcdef1234567890abcdef1234567890abcdef12', $audit->repository_commit_sha);
        $this->assertNotNull($audit->overall_score);
        $cats = $audit->categories()->get()->keyBy('category_key');
        $this->assertSame('fail', $cats['multi_tenant_isolation']->status); // tidak ada tenant manager di tree
        $this->assertSame(20, $cats['multi_tenant_isolation']->score);
        $this->assertSame('warning', $cats['automated_testing']->status); // test ada tapi tidak dieksekusi
        $this->assertSame('fail', $cats['saas_core_integration_readiness']->status);
        $this->assertSame('warning', $cats['flutter_compatibility']->status);
        $this->assertNotEmpty($cats['architecture_code_quality']->evidence);
        $this->assertStringContainsString('acme/resto@main', $cats['architecture_code_quality']->evidence);
        $this->assertSame('pass', $cats['multi_outlet_management']->status); // migration outlets ada di tree
        // Kategori berskor wajib punya bukti.
        foreach ($audit->categories as $c) {
            if ($c->status !== 'not_audited') {
                $this->assertNotEmpty($c->evidence, 'bukti kosong untuk '.$c->category_key);
                $this->assertNotNull($c->score);
            } else {
                $this->assertNull($c->score);
            }
        }
    }

    public function test_inaccessible_private_repository_is_not_given_fake_score(): void
    {
        Http::fake(['https://api.github.com/repos/acme/private-repo*' => Http::response(['message' => 'Not Found'], 404)]);
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-laundry')->firstOrFail();
        $product->update(['repository_url' => 'https://github.com/acme/private-repo']);

        $this->actingAs($super, 'saas')->post(route('saas.products.sync', $product->getKey()))
            ->assertSessionHasErrors('repository');
        $this->assertSame('not_found', $product->fresh()->repository_status);

        $this->actingAs($super, 'saas')->post(route('saas.products.audit.run', $product->getKey()))
            ->assertSessionHas('success');
        $audit = ProductAudit::where('product_id', $product->getKey())->latest('id')->firstOrFail();
        $this->assertNull($audit->overall_score);
        $this->assertSame('not_audited', $audit->overall_status);
        $this->assertSame(13, $audit->categories()->where('status', 'not_audited')->count());
        $this->assertStringContainsString('tidak dapat diaudit', (string) $audit->summary);
    }

    public function test_local_audit_for_saas_core_and_saaretail_uses_local_evidence(): void
    {
        app(ProductRegistryService::class)->ensureDefaults();
        $core = Product::where('slug', 'saas-core')->firstOrFail();
        $audit = app(ApplicationAuditService::class)->runRepositoryAudit($core);
        $this->assertSame('local', $audit->audit_type);
        $this->assertNotNull($audit->overall_score);
        $this->assertGreaterThanOrEqual(70, $audit->overall_score);
        $cats = $audit->categories()->get()->keyBy('category_key');
        $this->assertSame('pass', $cats['multi_tenant_isolation']->status);
        $this->assertSame('pass', $cats['saas_core_integration_readiness']->status);
        $this->assertSame('not_audited', $cats['flutter_compatibility']->status);
        $this->assertNull($cats['flutter_compatibility']->score);
        $this->assertStringContainsString('docs/SAAS_CORE/TEST_REPORT.md', (string) $cats['automated_testing']->evidence);

        $retail = Product::where('slug', 'pos-retail')->firstOrFail();
        $this->assertSame('https://github.com/linducip2208/posretail', $retail->repository_url);
        $saaretail = Product::where('slug', 'saaretail')->firstOrFail();
        $this->assertSame('https://github.com/linducip2208/saaretail', $saaretail->repository_url);
        $audit2 = app(ApplicationAuditService::class)->runRepositoryAudit($saaretail);
        $this->assertSame('local', $audit2->audit_type);
        $this->assertSame('warning', $audit2->categories()->where('category_key', 'flutter_compatibility')->value('status'));
        $this->assertStringContainsString('REPOSITORY_CORRECTION_POS_RETAIL_AUDIT', (string) $audit2->categories()->where('category_key', 'saas_core_integration_readiness')->value('evidence'));
        $this->assertSame('in_progress', $retail->fresh()->integration_status);
        $this->assertSame('https://github.com/linducip2208/posretail', $retail->fresh()->repository_url);
    }

    // ── RBAC Product Manager / Auditor / Viewer ────────────────────────

    public function test_rbac_product_manager_auditor_viewer(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true])->assertSuccessful();
        app(ProductRegistryService::class)->ensureDefaults();
        $product = Product::where('slug', 'pos-apotek')->firstOrFail();

        $pm = $this->staff('product_manager', 'pm@test.local');
        $auditor = $this->staff('auditor', 'auditor@test.local');
        $viewer = $this->staff('viewer', 'viewer@test.local');

        // Viewer: hanya lihat dashboard/laporan.
        $this->actingAs($viewer, 'saas')->get('/saas/products')->assertOk();
        $this->actingAs($viewer, 'saas')->get('/saas/products/list')->assertOk();
        $this->actingAs($viewer, 'saas')->get(route('saas.products.show', $product->getKey()))->assertOk();
        $this->actingAs($viewer, 'saas')->get('/saas/audits')->assertOk();
        $this->actingAs($viewer, 'saas')->get('/saas/audits/create')->assertForbidden();
        $this->actingAs($viewer, 'saas')->post(route('saas.products.store'), ['slug' => 'x', 'name' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'saas')->post(route('saas.audits.store'), ['product_id' => $product->getKey(), 'categories' => []])->assertForbidden();

        // Product Manager: kelola produk + audit.
        $this->actingAs($pm, 'saas')->post(route('saas.products.store'), [
            'slug' => 'pos-kafe', 'name' => 'POS Kafe', 'status' => 'draft',
        ])->assertSessionHas('success');
        $this->actingAs($pm, 'saas')->get('/saas/audits/create')->assertOk();
        $this->actingAs($pm, 'saas')->post(route('saas.audits.store'), [
            'product_id' => $product->getKey(),
            'categories' => ['architecture_code_quality' => ['score' => 82, 'evidence' => 'composer.json']],
        ])->assertSessionHas('success');

        // Auditor: jalankan & lihat audit, tidak boleh kelola produk.
        $this->actingAs($auditor, 'saas')->get('/saas/audits/create')->assertOk();
        $this->actingAs($auditor, 'saas')->post(route('saas.products.store'), ['slug' => 'nope', 'name' => 'Nope'])->assertForbidden();
        $this->actingAs($auditor, 'saas')->post(route('saas.products.audit.run', $product->getKey()))->assertSessionHas('success');
        $this->actingAs($auditor, 'saas')->get('/saas/audits')->assertOk();
    }

    public function test_dashboard_metrics_reflect_actual_audits(): void
    {
        $super = $this->makeSuperadmin();
        app(ProductRegistryService::class)->ensureDefaults();
        $retail = Product::where('slug', 'pos-retail')->firstOrFail();
        $resto = Product::where('slug', 'pos-resto')->firstOrFail();
        $apotek = Product::where('slug', 'pos-apotek')->firstOrFail();
        app(ApplicationAuditService::class)->record($retail, [
            'architecture_code_quality' => ['score' => 90, 'evidence' => 'composer.json'],
        ], ['title' => 'Audit Lulus']);
        app(ApplicationAuditService::class)->record($resto, [
            'architecture_code_quality' => ['score' => 40, 'evidence' => 'tree github'],
        ], ['title' => 'Audit Gagal']);
        // apotek belum diaudit.

        $res = $this->actingAs($super, 'saas')->get('/saas/products');
        $res->assertOk()
            ->assertSee('Audit Lulus', false)
            ->assertSee('Audit Gagal', false)
            ->assertSee('90/100', false)
            ->assertSee('40/100', false)
            ->assertSee('NOT AUDITED', false);
        $this->assertSame(2, ProductAudit::count());
    }
}
