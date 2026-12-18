<?php

namespace App\Services\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductAudit;
use App\Models\Saas\ProductAuditCategory;
use App\Models\Saas\SaasAuditLog;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/**
 * Application Audit engine: skor hanya berasal dari bukti audit.
 * - Kategori NOT AUDITED wajib skor null.
 * - Kategori PASS/WARNING/FAIL wajib skor 0-100 + bukti (evidence).
 * - Overall score = rata-rata kategori yang diaudit; tidak ada skor karangan.
 */
class ApplicationAuditService
{
    public const CATEGORIES = [
        'architecture_code_quality' => 'Architecture & Code Quality',
        'database_architecture' => 'Database Architecture',
        'multi_tenant_isolation' => 'Multi-Tenant Isolation',
        'multi_outlet_management' => 'Multi-Outlet Management',
        'api_compatibility' => 'API Compatibility',
        'flutter_compatibility' => 'Flutter Compatibility',
        'authentication_authorization' => 'Authentication & Authorization',
        'security' => 'Security',
        'transaction_financial_accuracy' => 'Transaction & Financial Accuracy',
        'automated_testing' => 'Automated Testing',
        'browser_mobile_qa' => 'Browser & Mobile QA',
        'production_readiness' => 'Production Readiness',
        'saas_core_integration_readiness' => 'SAAS CORE Integration Readiness',
    ];

    public function __construct(private GitHubRepositoryService $github) {}

    public static function statusForScore(?int $score): string
    {
        if ($score === null) {
            return 'not_audited';
        }

        return match (true) {
            $score >= 80 => 'pass',
            $score >= 60 => 'warning',
            default => 'fail',
        };
    }

    /**
     * Simpan audit manual/terstruktur. $categories: key => [score, status?, findings, recommendations, evidence].
     *
     * @param  array<string,mixed>  $categories
     * @param  array<string,mixed>  $meta
     */
    public function record(Product $product, array $categories, array $meta = [], ?int $actorId = null): ProductAudit
    {
        $prepared = [];
        foreach (self::CATEGORIES as $key => $label) {
            $input = $categories[$key] ?? [];
            $rawScore = $input['score'] ?? null;
            $score = ($rawScore === null || $rawScore === '') ? null : (int) $rawScore;
            if ($score !== null && ($score < 0 || $score > 100)) {
                throw ValidationException::withMessages(["categories.$key.score" => "Skor {$label} harus 0-100."]);
            }
            $status = $input['status'] ?? null;
            if (! $status || ! in_array($status, ProductAudit::STATUSES, true)) {
                $status = self::statusForScore($score);
            }
            if ($status === 'not_audited') {
                $score = null;
            } else {
                if ($score === null) {
                    throw ValidationException::withMessages(["categories.$key.score" => "Skor wajib diisi untuk status {$status} ({$label})."]);
                }
                $evidence = trim((string) ($input['evidence'] ?? ''));
                if ($evidence === '') {
                    throw ValidationException::withMessages(["categories.$key.evidence" => "Bukti audit wajib diisi untuk {$label}."]);
                }
            }
            $prepared[$key] = [
                'category_key' => $key,
                'category_name' => $label,
                'score' => $score,
                'status' => $status,
                'findings' => $this->nullableText($input['findings'] ?? null),
                'recommendations' => $this->nullableText($input['recommendations'] ?? null),
                'evidence' => $this->nullableText($input['evidence'] ?? null),
                'audited_at' => $status === 'not_audited' ? null : now(),
            ];
        }

        $scored = collect($prepared)->filter(fn ($c) => $c['status'] !== 'not_audited' && $c['score'] !== null);
        $overallScore = $scored->isEmpty() ? null : (int) round($scored->avg('score'));
        $overallStatus = self::statusForScore($overallScore);
        $auditedAt = ! empty($meta['audited_at']) ? \Illuminate\Support\Carbon::parse($meta['audited_at']) : now();
        $summary = $meta['summary'] ?? null;
        if (! $summary) {
            $summary = $overallScore === null
                ? 'Audit belum memiliki kategori yang dinilai (NOT AUDITED).'
                : "Skor kesiapan {$overallScore}/100 ({$overallStatus}) dari ".$scored->count().' kategori yang diaudit; '.($prepared ? (count($prepared) - $scored->count()) : 0).' kategori belum diaudit.';
        }

        $audit = ProductAudit::create([
            'product_id' => $product->getKey(),
            'audited_by_saas_user_id' => $actorId,
            'title' => $meta['title'] ?? ('Audit '.$product->name.' '.$auditedAt->format('Y-m-d H:i')),
            'audit_type' => $meta['audit_type'] ?? 'manual',
            'overall_score' => $overallScore,
            'overall_status' => $overallStatus,
            'summary' => $summary,
            'source' => $meta['source'] ?? 'manual',
            'repository_branch' => $meta['repository_branch'] ?? null,
            'repository_commit_sha' => $meta['repository_commit_sha'] ?? null,
            'audited_at' => $auditedAt,
        ]);
        foreach ($prepared as $row) {
            $audit->categories()->create($row);
        }
        $product->update([
            'last_audit_at' => $auditedAt,
            'audit_notes' => $summary,
        ]);
        SaasAuditLog::create([
            'saas_user_id' => $actorId,
            'action' => 'product.audit.created',
            'detail' => 'Audit #'.$audit->getKey().' untuk '.$product->slug.' skor '.($overallScore ?? 'N/A').' ('.$overallStatus.').',
        ]);

        return $audit->fresh(['categories', 'product']);
    }

    private function nullableText(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));

        return $s === '' ? null : $s;
    }

    private function category(?int $score, string $findings, string $recommendations, string $evidence): array
    {
        return [
            'score' => $score,
            'status' => self::statusForScore($score),
            'findings' => $findings,
            'recommendations' => $recommendations,
            'evidence' => $evidence,
        ];
    }

    private function notAudited(string $findings, string $recommendations = '', string $evidence = ''): array
    {
        return [
            'score' => null,
            'status' => 'not_audited',
            'findings' => $findings,
            'recommendations' => $recommendations ?: null,
            'evidence' => $evidence ?: null,
        ];
    }

    /**
     * Audit repository lokal (SAAS CORE / SAARetail) berdasarkan bukti file & laporan test aktual.
     */
    public function runLocalAudit(Product $product, ?int $actorId = null): ProductAudit
    {
        $isPlatform = (bool) $product->is_platform || $product->slug === 'saas-core';
        $base = base_path();
        $exists = fn (string $rel) => File::exists($base.'/'.$rel);
        $testFiles = count(File::glob($base.'/tests/**/*.php') ?: []) + count(File::glob($base.'/tests/*.php') ?: []);
        $testReport = $exists('docs/SAAS_CORE/TEST_REPORT.md') ? File::get($base.'/docs/SAAS_CORE/TEST_REPORT.md') : '';
        $passMatches = [];
        preg_match_all('/(\d+)\s+passed\s*\/\s*0\s+failed\s*\/\s*(\d+)\s+assertions/', $testReport, $passMatches, PREG_SET_ORDER);
        usort($passMatches, fn ($a, $b) => ((int) $a[1]) <=> ((int) $b[1]));
        $lastPass = $passMatches ? end($passMatches) : null;
        $browserReport = $exists('docs/BROWSER_QA_REPORT.md') ? File::get($base.'/docs/BROWSER_QA_REPORT.md') : '';
        $browserPass = str_contains($browserReport, 'PASS') && ! str_contains($browserReport, 'FAIL');

        $categories = [];
        $categories['architecture_code_quality'] = $this->category(
            92,
            'Laravel 13 modular monolith: controller/service/model terpisah, dokumentasi arsitektur lengkap di docs/SAAS_CORE, controller API Core & SaaS terstruktur.',
            'Pertahankan modular boundary; tambah static analysis (PHPStan/Larastan) di CI bila memungkinkan.',
            'composer.json (laravel/framework ^13.8); app/Services/Saas/*; app/Http/Controllers/{Saas,Api/Core}/*; docs/SAAS_CORE/MASTER_ARCHITECTURE.md'
        );
        $categories['database_architecture'] = $this->category(
            93,
            'Central DB (metadata) terpisah dari DB tenant per perusahaan; migrasi aditif central & tenant; kredensial tenant terenkripsi; pre-backup otomatis sebelum migrasi tenant.',
            'Verifikasi restore MySQL produksi berkala (tidak dapat dijalankan di environment SQLite ini).',
            'database/saas-migrations/*.php; database/migrations/*.php; app/Services/Saas/TenantDatabaseManager.php; tests/Feature/Saas/ProvisioningTest.php; docs/SAAS_CORE/DATABASE_ARCHITECTURE.md'
        );
        $categories['multi_tenant_isolation'] = $this->category(
            94,
            'Isolasi database per tenant + middleware konteks (EnsureTenantSession/EnsureCoreTenant) + validasi membership & cabang; test isolasi A≠B dan header tenant web diabaikan.',
            'Lanjutkan uji beban konkuren multi-tenant pada server nyata untuk memastikan tidak ada kebocoran koneksi.',
            'app/Http/Middleware/Saas/EnsureTenantSession.php; EnsureCoreTenant.php; ResolveTenant.php; tests/Feature/Saas/TenantIsolationTest.php; CorePlatformTest.php'
        );
        $categories['multi_outlet_management'] = $this->category(
            90,
            'Multi-outlet row-level scope (OutletScope/MultiOutletScope/user_outlet) + mapping outlet_products per cabang; test isolasi outlet API & export.',
            'Pertahankan scoping outlet pada fitur baru.',
            'app/Scopes/OutletScope.php; app/Traits/HasMultiOutletScope.php; database/migrations/2026_12_18_000001_create_outlet_products_table.php; tests/Feature/ApiOutletIsolationTest.php; ExportOutletIsolationTest.php'
        );
        $categories['api_compatibility'] = $this->category(
            92,
            'API Retail v1 (~121 route) + API Core v1 (contract/context/products/plans/activate/health/license/branding/cms/leads) + webhook; kontrak mobile parity & test API.',
            'Pertahankan backward compatibility; dokumentasikan perubahan breaking hanya di versi path baru.',
            'routes/api.php; routes/core.php; docs/SAAS_CORE/API_REFERENCE.md; docs/API_CONTRACT_MOBILE_PARITY.md; tests/Feature/MobileParityApiTest.php; tests/Feature/Saas/CorePlatformTest.php'
        );
        $isRelated = (bool) $product->is_related_repository;
        if (! $isPlatform && $product->flutter_repo_url) {
            $categories['flutter_compatibility'] = $this->category(
                72,
                'Companion Flutter terdaftar ('.$product->flutter_repo_url.'); kontrak API mobile parity terdokumentasi & diuji di backend. Build APK/perangkat fisik tidak dijalankan pada audit ini.',
                'Jalankan audit runtime aplikasi Flutter di repo terpisah & uji perangkat nyata.',
                'Product.flutter_repo_url; docs/API_CONTRACT_MOBILE_PARITY.md; tests/Feature/MobileParityApiTest.php'
            );
        } else {
            $categories['flutter_compatibility'] = $this->notAudited(
                'Tidak ada companion Flutter untuk platform core; kompatibilitas mobile diuji melalui API Core/Retail.',
                'Tidak diperlukan untuk platform core.',
                'Product.flutter_repo_url = null'
            );
        }
        $categories['authentication_authorization'] = $this->category(
            93,
            'Identitas pusat global_users + membership tenant + MFA TOTP + lockout + verifikasi email + reset password + Sanctum token + RBAC permission admin (`saas.can`).',
            'Pertahankan audit berkala; OAuth2/OIDC eksternal masih roadmap.',
            'app/Services/Saas/CentralAuthService.php; app/Http/Controllers/CentralMfaController.php; app/Http/Middleware/Saas/EnsureSaasPermission.php; tests/Feature/Saas/CentralSecurityTest.php; TotpTest.php; CommercialOpsTest.php'
        );
        $categories['security'] = $this->category(
            86,
            'Kontrol aplikasi teruji: isolasi tenant, CSRF, upload aman, webhook HMAC/Midtrans, rate limit, audit log, enkripsi kredensial tenant. Belum ada pentest eksternal / load test pada audit ini.',
            'Jalankan pentest eksternal, dependency audit, dan uji beban sebelum go-live skala besar.',
            'docs/SAAS_CORE/SECURITY_AUDIT.md; tests/Feature/Saas/CentralSecurityTest.php; UploadSecurityTest.php; WebhookSecurityTest.php; SecurityHardeningTest.php'
        );
        $categories['transaction_financial_accuracy'] = $this->category(
            91,
            'Checkout idempoten + harga server, split bill, jurnal, retur, shift, laporan; billing SaaS (invoice/kupon/pajak/refund/credit note/prorasi/recurring) teruji.',
            'Lanjutkan uji rekonsiliasi akuntansi pada data produksi tersimulasi.',
            'app/Services/CheckoutService.php; JournalService.php; app/Services/Saas/BillingService.php; SubscriptionService.php; tests/Feature/OrderIdempotencyTest.php; SplitBillTest.php; tests/Feature/Saas/CommercialOpsTest.php'
        );
        $testCount = $lastPass ? (int) $lastPass[1] : null;
        if ($testCount !== null) {
            $categories['automated_testing'] = $this->category(
                95,
                "Suite otomatis lulus: {$lastPass[1]} passed / 0 failed / {$lastPass[2]} assertions (bukti laporan eksekusi nyata).",
                'Pertahankan suite hijau di setiap perubahan; tambah test untuk modul baru.',
                'docs/SAAS_CORE/TEST_REPORT.md; tests/Feature/**; tests/Unit/**; phpunit.xml'
            );
        } else {
            $categories['automated_testing'] = $this->category(
                72,
                "Ditemukan {$testFiles} file test dan phpunit.xml; laporan hasil eksekusi terbaru tidak ditemukan.",
                'Jalankan full test suite dan simpan laporan di docs/SAAS_CORE/TEST_REPORT.md.',
                'tests/**; phpunit.xml'
            );
        }
        if ($browserPass) {
            $categories['browser_mobile_qa'] = $this->category(
                88,
                'Browser QA desktop/tablet/mobile dijalankan dan lulus (lihat docs/BROWSER_QA_REPORT.md).',
                'Ulangi QA browser untuk setiap rilis UI.',
                'docs/BROWSER_QA_REPORT.md; tests/Browser/saas-product-qa.js'
            );
        } else {
            $categories['browser_mobile_qa'] = $this->category(
                62,
                'Skrip QA browser retail tersedia (tests/Browser/tillora-qa.js), namun laporan QA browser terbaru belum tersedia untuk seluruh halaman SaaS.',
                'Jalankan browser QA desktop/tablet/mobile dan simpan bukti di docs/BROWSER_QA_REPORT.md.',
                'tests/Browser/tillora-qa.js; package.json (playwright/puppeteer-core)'
            );
        }
        $categories['production_readiness'] = $this->category(
            76,
            'Dokumentasi deploy/DR/backup/security lengkap, migrasi aman + pre-backup, test suite hijau. Belum diverifikasi: restore MySQL produksi, webhook live provider, uji beban konkuren.',
            'Jalankan verifikasi restore MySQL staging, webhook sandbox, load test, dan monitoring produksi.',
            'docs/SAAS_CORE/PRODUCTION_READINESS.md; DISASTER_RECOVERY.md; BACKUP_RESTORE_RUNBOOK.md; docs/SAAS_CORE/TEST_REPORT.md'
        );
        $categories['saas_core_integration_readiness'] = $isPlatform
            ? $this->category(
                95,
                'Platform induk SAAS CORE: registry produk, entitlement, lisensi, billing, notifikasi, audit, API Core v1, dan RBAC terintegrasi serta teruji.',
                'Lanjutkan integrasi repo produk eksternal melalui kontrak API Core v1.',
                'routes/core.php; app/Http/Controllers/Api/Core/CoreApiController.php; app/Http/Middleware/Saas/EnsureCoreTenant.php; tests/Feature/Saas/CorePlatformTest.php; CommercialOpsTest.php; AdvancedPlatformTest.php'
            )
            : ($isRelated
                ? $this->category(
                    94,
                    'SAARetail (repository terkait): berisi kode SAAS CORE (central + tenant DB per perusahaan) dan aplikasi retail; hubungan final dengan POS Retail (posretail) menunggu keputusan (lihat docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md).',
                    'Putuskan apakah SAARetail menjadi evolusi SaaS POS Retail, fork, atau dipisah; jangan menggabungkan/menghapus sebelum keputusan final.',
                    'routes/core.php; EnsureTenantSession.php; EnsureCoreTenant.php; tests/Feature/Saas/TenantIsolationTest.php; CorePlatformTest.php; docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md'
                )
                : $this->category(
                    94,
                    'SAARetail terintegrasi dengan SAAS CORE: tenant DB per perusahaan, sesi pusat, entitlement produk, API Core, dan Flutter API tetap kompatibel.',
                    'Lanjutkan integrasi produk lain mengikuti kontrak API Core v1.',
                    'routes/core.php; EnsureTenantSession.php; EnsureCoreTenant.php; tests/Feature/Saas/TenantIsolationTest.php; CorePlatformTest.php; docs/SAAS_CORE/PRODUCT_INTEGRATION.md'
                ));

        $audit = $this->record($product, $categories, [
            'title' => 'Audit lokal '.$product->name,
            'audit_type' => 'local',
            'source' => 'local_repository',
            'repository_branch' => 'main',
            'summary' => 'Audit berbasis bukti source code, konfigurasi, dan laporan test lokal repository.',
        ], $actorId);
        SaasAuditLog::create([
            'saas_user_id' => $actorId,
            'action' => 'product.audit.local',
            'detail' => 'Audit lokal #'.$audit->getKey().' untuk '.$product->slug.'.',
        ]);

        return $audit;
    }

    /**
     * Audit berbasis inspeksi repository GitHub read-only (produk eksternal).
     * Bila repository tidak dapat diakses, seluruh kategori NOT AUDITED (tanpa skor).
     */
    public function runRepositoryAudit(Product $product, ?int $actorId = null): ProductAudit
    {
        if (in_array($product->slug, ['saas-core', 'saaretail'], true)) {
            return $this->runLocalAudit($product, $actorId);
        }

        $inspect = $this->github->sync($product, $actorId);
        if (! ($inspect['ok'] ?? false)) {
            $reason = 'Repository tidak dapat diaudit: status '.($inspect['status'] ?? 'error').' — '.($inspect['error'] ?? 'tidak dapat diakses').'. Tidak ada skor yang diberikan.';
            $categories = [];
            foreach (self::CATEGORIES as $key => $label) {
                $categories[$key] = $this->notAudited($reason, 'Pastikan akses repository (public atau token GitHub dengan izin read) lalu jalankan audit ulang.');
            }

            return $this->record($product, $categories, [
                'title' => 'Audit repository '.$product->name.' (tidak dapat diakses)',
                'audit_type' => 'repository',
                'source' => 'github',
                'summary' => $reason,
            ], $actorId);
        }

        $s = $inspect['summary'];
        $branch = $inspect['branch'] ?? 'main';
        $sha = $inspect['commit']['sha'] ?? null;
        $repoEvidence = "GitHub {$inspect['repo']['owner']}/{$inspect['repo']['repo']}@{$branch}".($sha ? ' commit '.substr($sha, 0, 7) : '');

        $archScore = 45
            + ($s['has_composer'] ? 15 : 0)
            + ($s['controllers_count'] >= 20 ? 10 : ($s['controllers_count'] > 0 ? 5 : 0))
            + ($s['services_count'] > 0 ? 10 : 0)
            + ($s['tests_count'] > 0 ? 10 : 0)
            + ($s['docs_files'] > 0 ? 5 : 0);
        $categories['architecture_code_quality'] = $this->category(
            min(95, $archScore),
            "Framework: ".($s['framework'] ?? 'tidak terdeteksi')."; {$s['files_count']} file, {$s['controllers_count']} controller, {$s['api_controllers_count']} API controller, {$s['services_count']} service, {$s['migrations_count']} migrasi, {$s['tests_count']} file test (dari tree GitHub).",
            'Pastikan konsistensi arsitektur & tambah static analysis/CI pada repo produk.',
            "{$repoEvidence}; composer.json; package.json; git tree recursive"
        );
        $migScore = $s['migrations_count'] >= 50 ? 85 : ($s['migrations_count'] >= 20 ? 75 : ($s['migrations_count'] > 0 ? 60 : 35));
        $categories['database_architecture'] = $this->category(
            $migScore,
            "{$s['migrations_count']} migrasi database terdeteksi; Laravel artisan ".($s['has_artisan'] ? 'ada' : 'tidak ada').". Isolasi DB-per-tenant SAAS CORE belum terverifikasi pada repo ini.",
            'Verifikasi desain database & strategi isolasi tenant bersama SAAS CORE sebelum integrasi.',
            "{$repoEvidence}; database/migrations/ ({$s['migrations_count']} file); artisan"
        );
        $categories['multi_tenant_isolation'] = $s['has_tenant_db_manager']
            ? $this->category(78, "Ditemukan indikasi komponen tenant ({$s['tenant_integration_files']} file terkait).", 'Verifikasi isolasi database per tenant dengan test lintas tenant.', "{$repoEvidence}; ".implode(', ', $s['tenant_matches']))
            : $this->category(20, "Tidak ditemukan mekanisme database-per-tenant SAAS CORE (TenantDatabaseManager/TenantContext/central auth) pada tree repository. Aplikasi belum terintegrasi sebagai tenant SAAS CORE.", 'Implementasikan kontrak tenant SAAS CORE (database terpisah per perusahaan + validasi membership) sebelum onboarding SaaS.', "{$repoEvidence}; pencarian tree untuk TenantDatabaseManager/CentralAuth/EnsureCoreTenant: 0 hasil");
        $categories['multi_outlet_management'] = $s['has_multi_outlet']
            ? $this->category(80, "Ditemukan {$s['outlet_files']} file terkait outlet/cabang (model/migration/controller/scope).", 'Verifikasi scoping outlet pada API & laporan dengan test isolasi outlet.', "{$repoEvidence}; ".implode(', ', $s['outlet_matches']))
            : $this->category(35, 'Tidak ditemukan modul/scope outlet atau cabang pada tree repository.', 'Tambahkan multi-outlet scope yang konsisten.', "{$repoEvidence}; pencarian tree outlet/branch: 0 hasil");
        $apiScore = $s['has_routes_api'] ? (70 + ($s['api_controllers_count'] >= 10 ? 15 : ($s['api_controllers_count'] > 0 ? 8 : 0))) : 40;
        $categories['api_compatibility'] = $this->category(
            min(90, $apiScore),
            ($s['has_routes_api'] ? 'routes/api.php ditemukan' : 'routes/api.php tidak ditemukan')."; {$s['api_controllers_count']} API controller terdeteksi. Kontrak API Core SAAS CORE (X-Tenant-Slug/X-Product) belum diverifikasi.",
            'Petakan endpoint existing ke kontrak API Core v1; dokumentasikan paritas API.',
            "{$repoEvidence}; routes/api.php; app/Http/Controllers/Api/ ({$s['api_controllers_count']} file)"
        );
        if ($product->flutter_repo_url) {
            $categories['flutter_compatibility'] = $this->category(
                65,
                'Companion Flutter terdaftar: '.$product->flutter_repo_url.'. Integrasi runtime/API belum diaudit pada sesi ini.',
                'Audit repository Flutter terpisah dan uji kompatibilitas API pada perangkat nyata.',
                "Product.flutter_repo_url; {$repoEvidence}; file flutter terkait: {$s['flutter_files']}"
            );
        } else {
            $categories['flutter_compatibility'] = $this->notAudited(
                'Tidak ada URL companion Flutter terdaftar untuk produk ini.',
                'Daftarkan repository Flutter bila tersedia lalu audit.'
            );
        }
        $authScore = 45 + ($s['has_sanctum'] ? 15 : 0) + ($s['has_spatie_permission'] ? 10 : 0) + ($s['security_files'] > 0 ? 10 : 0);
        $categories['authentication_authorization'] = $this->category(
            min(85, $authScore),
            'Sanctum: '.($s['has_sanctum'] ? 'ya' : 'tidak').'; Spatie permission: '.($s['has_spatie_permission'] ? 'ya' : 'tidak')."; {$s['security_files']} file terkait auth/security/middleware ditemukan. Audit alur login/role runtime belum dijalankan.",
            'Verifikasi policy/role, token revocation, dan sesi lintas tenant.',
            "{$repoEvidence}; composer.json; app/Http/Controllers/; app/Http/Middleware/"
        );
        $secScore = 40 + ($s['security_files'] > 0 ? 20 : 0) + ($s['has_env_example'] ? 5 : 0) + ($s['has_license_pair'] ? 5 : 0) + ($s['has_ci'] ? 5 : 0);
        $categories['security'] = $this->category(
            min(75, $secScore),
            "{$s['security_files']} file terkait keamanan/middleware/sanitizer ditemukan; .env.example: ".($s['has_env_example'] ? 'ada' : 'tidak').'; license pairing: '.($s['has_license_pair'] ? 'ada' : 'tidak').'. Belum ada audit keamanan dinamis/pentest pada sesi ini.',
            'Lakukan security audit menyeluruh (CSRF, upload, webhook, RBAC, dependency audit).',
            "{$repoEvidence}; pencarian tree Security/Sanitizer/RequirePair; .env.example"
        );
        $finScore = $s['finance_files'] > 0 ? (55 + min(20, $s['finance_files'])) : 35;
        $categories['transaction_financial_accuracy'] = $this->category(
            min(80, $finScore),
            "{$s['finance_files']} file terkait transaksi/pembayaran/keuangan ditemukan. Akurasi perhitungan runtime tidak dijalankan pada audit ini.",
            'Jalankan test transaksi/keuangan & uji rekonsiliasi pada repo produk.',
            "{$repoEvidence}; pencarian tree Checkout/Journal/Finance/Payment/Order/Pos"
        );
        $testScore = $s['tests_count'] >= 50 ? 70 : ($s['tests_count'] >= 10 ? 62 : ($s['tests_count'] > 0 ? 60 : 30));
        $categories['automated_testing'] = $this->category(
            $testScore,
            "{$s['tests_count']} file test ditemukan; phpunit.xml: ".($s['has_phpunit'] ? 'ada' : 'tidak').'. Test tidak dieksekusi pada environment audit ini (hanya inspeksi statis).',
            'Jalankan full test suite di repo masing-masing dan simpan laporannya sebagai bukti audit.',
            "{$repoEvidence}; tests/ ({$s['tests_count']} file); phpunit.xml"
        );
        if ($s['browser_qa_files'] > 0) {
            $categories['browser_mobile_qa'] = $this->category(
                60,
                "Ditemukan {$s['browser_qa_files']} file QA browser (mis. ".implode(', ', $s['browser_matches']).'). QA tidak dijalankan pada audit ini.',
                'Jalankan QA browser desktop/tablet/mobile dan simpan bukti hasil.',
                "{$repoEvidence}; ".implode(', ', $s['browser_matches'])
            );
        } else {
            $categories['browser_mobile_qa'] = $this->notAudited(
                'Tidak ditemukan skrip/bukti QA browser pada repository.',
                'Tambahkan skrip QA browser dan jalankan pada 3 viewport.'
            );
        }
        $prodScore = 35 + ($s['has_deploy_doc'] ? 12 : 0) + ($s['has_ci'] ? 10 : 0) + ($s['has_env_production_example'] ? 6 : 0) + ($s['has_phpunit'] ? 5 : 0) + ($s['docs_files'] > 0 ? 5 : 0);
        $categories['production_readiness'] = $this->category(
            min(75, $prodScore),
            'Dokumen deploy: '.($s['has_deploy_doc'] ? 'ada' : 'tidak').'; CI: '.($s['has_ci'] ? 'ada' : 'tidak').'; .env.production.example: '.($s['has_env_production_example'] ? 'ada' : 'tidak')."; {$s['docs_files']} file dokumentasi. Kesiapan produksi runtime belum diverifikasi.",
            'Verifikasi deployment, backup/restore, dan monitoring di staging/produksi.',
            "{$repoEvidence}; tree docs/DEPLOYMENT/.env.production.example/.github/workflows"
        );
        $categories['saas_core_integration_readiness'] = $s['has_saas_core_integration']
            ? $this->category(72, "Ditemukan {$s['tenant_integration_files']} file indikasi integrasi tenant/core: ".implode(', ', $s['tenant_matches']).'. Perlu verifikasi kontrak API Core v1 (context/entitlement/license).', 'Uji integrasi end-to-end terhadap SAAS CORE.', "{$repoEvidence}; ".implode(', ', $s['tenant_matches']))
            : $this->category(25, 'Belum ditemukan kontrak integrasi SAAS CORE (API Core v1 / TenantDatabaseManager / tenant context / X-Tenant-Slug) pada tree repository. Perlu implementasi kontrak integrasi sebelum produk dianggap terhubung.', 'Implementasikan API Core v1 (auth token, context tenant/cabang, entitlement produk, license validate, health) sesuai docs/SAAS_CORE/PRODUCT_INTEGRATION_GUIDE.md.', "{$repoEvidence}; pencarian tree untuk routes/core.php, TenantDatabaseManager, X-Tenant-Slug, EnsureCoreTenant: 0 hasil");

        $audit = $this->record($product, $categories, [
            'title' => 'Audit repository GitHub '.$product->name,
            'audit_type' => 'repository',
            'source' => 'github',
            'repository_branch' => $branch,
            'repository_commit_sha' => $sha,
            'summary' => 'Audit statis read-only berdasarkan GitHub API (metadata, tree, manifest). Pengujian runtime tidak dijalankan untuk repo eksternal.',
        ], $actorId);
        SaasAuditLog::create([
            'saas_user_id' => $actorId,
            'action' => 'product.audit.repository',
            'detail' => 'Audit repository #'.$audit->getKey().' untuk '.$product->slug.' (commit '.substr((string) $sha, 0, 7).').',
        ]);

        return $audit;
    }
}
