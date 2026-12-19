<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasCmsSetting;
use Illuminate\Support\Str;

/**
 * Konten & template landing page SAAS CORE yang dikelola penuh dari CMS.
 * Semua teks landing dapat diubah lewat /saas/cms/landing; produk, harga,
 * add-on, FAQ/testimoni/artikel tetap berasal dari sumber datanya masing-masing.
 */
class LandingContentService
{
    public const TEMPLATES = [
        'mockup' => [
            'label' => 'SAAS CORE Mockup (Aktif)',
            'short' => 'Mockup',
            'description' => 'Tampilan sesuai mockup: hero laptop + ponsel, strip 6 aplikasi, kartu arsitektur & fitur, trust strip, pricing, footer navy.',
        ],
        'minimal' => [
            'label' => 'Minimal Clean',
            'short' => 'Minimal',
            'description' => 'Tampilan bersih terang: hero dua kolom ringan, kartu produk putih, fitur grid, pricing jelas, tanpa ilustrasi berat.',
        ],
        'bold' => [
            'label' => 'Bold Enterprise',
            'short' => 'Bold',
            'description' => 'Hero biru gelap kontras tinggi dengan aksen cyan, kartu kaca, penekanan keamanan enterprise & skala bisnis.',
        ],
    ];

    public const GROUPS = [
        'hero' => 'Hero & Navigasi',
        'products' => 'Bagian Produk',
        'architecture' => 'Arsitektur SaaS',
        'features' => 'Fitur Unggulan',
        'trust' => 'Trust Strip & Harga',
        'pricing' => 'Paket & Enterprise',
        'addons' => 'Add-on, Artikel & Testimoni',
        'faq' => 'FAQ & Kontak',
        'cta' => 'CTA Akhir & Footer',
    ];

    public const SECTION_STYLES = [
        'light' => 'Putih bersih',
        'tint' => 'Biru lembut',
        'dark' => 'Navy gelap',
    ];

    public const SECTION_ALIGNS = [
        'left' => 'Kiri',
        'center' => 'Tengah',
    ];

    public function __construct(private CmsService $cms) {}

    /** @return array<string,array<string,mixed>> */
    public function templates(): array
    {
        return self::TEMPLATES;
    }

    /** @return array<string,array<string,mixed>> */
    public function fields(): array
    {
        $line = 'Satu baris satu item. Format opsional: ikon|teks (contoh: bi-shop|Retail).';
        $text = fn (string $group, string $label, string $default, int $max = 500) => [
            'group' => $group, 'label' => $label, 'type' => 'text', 'default' => $default, 'max' => $max,
        ];
        $area = fn (string $group, string $label, string $default, string $help = '', int $max = 5000) => [
            'group' => $group, 'label' => $label, 'type' => 'textarea', 'default' => $default, 'help' => $help, 'max' => $max,
        ];

        return [
            // Hero
            'landing_badge' => $text('hero', 'Badge hero', 'SAAS CORE — One Platform. Six Solutions.', 190),
            'landing_title' => $text('hero', 'Headline utama', 'Satu Platform. Enam Solusi. Bisnis Tanpa Batas.', 255),
            'landing_subtitle' => $area('hero', 'Deskripsi hero', 'SAAS CORE menghadirkan ekosistem aplikasi bisnis dalam satu platform, dengan database terisolasi per tenant, keamanan enterprise, multi-cabang, dan laporan bisnis terintegrasi.', 'Gunakan {site_name} untuk nama situs.', 1000),
            'landing_cta_primary' => $text('hero', 'Label CTA utama (ke /daftar)', 'Mulai Uji Coba Gratis 14 Hari', 120),
            'landing_cta_secondary' => $text('hero', 'Label CTA sekunder (ke /login)', 'Lihat Demo', 120),
            'landing_hero_note' => $text('hero', 'Catatan ilustrasi hero', 'Ilustrasi dashboard · data contoh', 190),
            'landing_meta_title' => $text('hero', 'Meta title landing', 'SAAS CORE — Satu Platform. Enam Solusi. Bisnis Tanpa Batas.', 190),
            'landing_meta_description' => $area('hero', 'Meta description landing', 'Ekosistem aplikasi bisnis dalam satu platform SaaS dengan database terisolasi per tenant, multi-cabang, laporan real-time, dan keamanan enterprise.', '', 500),
            'landing_checks' => $area('hero', 'Checklist hero', "bi-check-lg|Multi-Tenant & Multi-Cabang\nbi-check-lg|Database Terpisah per Tenant\nbi-check-lg|Keamanan Enterprise\nbi-check-lg|Laporan Real-Time\nbi-check-lg|CMS & White-Label\nbi-check-lg|Dukungan Profesional", $line, 2000),

            // Products
            'landing_products_eyebrow' => $text('products', 'Eyebrow produk', 'Ekosistem Produk', 120),
            'landing_products_title' => $text('products', 'Judul bagian produk', '6 Aplikasi Bisnis dalam Satu Ekosistem', 190),
            'landing_products_subtitle' => $area('products', 'Subjudul bagian produk', 'Satu platform, satu akun, dan database terisolasi untuk setiap aplikasi dan tenant.', '', 500),
            'landing_product_subtitles' => $area('products', 'Subjudul per produk', "pos-retail=Toko & Minimarket\npos-resto=Cafe & Restoran\npos-bengkel=Service & Sparepart\npos-laundry=Laundry & Dry Clean\npos-apotek=Apotek & Kesehatan", "Format: slug=subjudul. Contoh: pos-retail=Toko & Minimarket", 2000),
            'landing_more_title' => $text('products', 'Judul tile aplikasi lainnya', 'Aplikasi Lainnya', 120),
            'landing_more_subtitle' => $text('products', 'Subjudul tile aplikasi lainnya', 'Sesuai Kebutuhan', 120),

            // Architecture
            'landing_arch_badge' => $text('architecture', 'Badge arsitektur', 'Arsitektur SaaS Modern', 120),
            'landing_arch_title' => $text('architecture', 'Judul arsitektur', 'Isolasi Penuh untuk Keamanan & Privasi Data', 190),
            'landing_arch_desc' => $area('architecture', 'Deskripsi arsitektur', 'Setiap aplikasi dan setiap tenant memiliki database terpisah, sehingga data bisnis Anda selalu aman dan tidak tercampur dengan pelanggan lain.', '', 800),
            'landing_arch_platform' => $text('architecture', 'Label platform induk', 'SAAS CORE Platform Induk', 120),
            'landing_arch_points' => $area('architecture', 'Checklist arsitektur', "bi-check-lg|Database per Tenant\nbi-check-lg|Isolasi Antar Aplikasi\nbi-check-lg|Keamanan Enterprise", $line, 1500),

            // Features
            'landing_features_badge' => $text('features', 'Badge fitur', 'Fitur Unggulan', 120),
            'landing_features_title' => $text('features', 'Judul fitur', 'Solusi Lengkap untuk Pertumbuhan Bisnis Anda', 190),
            'landing_features' => $area('features', 'Daftar fitur unggulan', "bi-lightning-charge-fill|Transaksi Cepat & Aman\nbi-box-seam|Manajemen Inventori\nbi-people-fill|CRM & Loyalitas\nbi-bar-chart-fill|Laporan Real-Time\nbi-buildings|Multi-Cabang\nbi-window-stack|CMS & White-Label\nbi-calculator|Akuntansi Terintegrasi\nbi-plug|Integrasi API & Flutter", $line, 2500),
            'landing_features_cta_label' => $text('features', 'Label tombol fitur', 'Jelajahi Semua Fitur', 120),
            'landing_features_cta_url' => $text('features', 'URL tombol fitur', '/fitur', 500),

            // Trust
            'landing_trust_title' => $text('trust', 'Judul trust strip', 'Dipercaya untuk Berbagai Industri', 190),
            'landing_trust_desc' => $area('trust', 'Deskripsi trust strip', 'Dibangun untuk retail, F&B, otomotif, laundry, dan apotek dengan alur kerja nyata.', '', 500),
            'landing_industries' => $area('trust', 'Daftar industri', "bi-shop|Retail\nbi-cup-hot|F&B\nbi-car-front|Otomotif\nbi-basket2|Laundry\nbi-capsule|Apotek", $line, 1500),
            'landing_price_teaser_title' => $text('trust', 'Judul teaser harga', 'Paket Berlangganan Fleksibel', 190),
            'landing_price_teaser_desc' => $text('trust', 'Deskripsi teaser harga', 'Pilih paket sesuai kebutuhan bisnis Anda.', 255),
            'landing_price_teaser_cta' => $text('trust', 'Label CTA teaser harga', 'Lihat Harga', 120),
            'landing_price_stat_1_label' => $text('trust', 'Label metrik 1 (jumlah aplikasi)', 'Aplikasi Tenant', 120),
            'landing_price_stat_2_label' => $text('trust', 'Label metrik 2 (jumlah paket)', 'Paket Layanan', 120),
            'landing_price_stat_3_value' => $text('trust', 'Nilai metrik 3', '1:1', 60),
            'landing_price_stat_3_label' => $text('trust', 'Label metrik 3', 'DB per Tenant', 120),
            'landing_quote_fallback' => $area('trust', 'Teks komitmen keamanan (bila belum ada testimoni)', 'Database terisolasi untuk setiap tenant dan aplikasi membantu bisnis tumbuh dengan aman dan terkontrol.', '', 800),
            'landing_quote_fallback_author' => $text('trust', 'Penulis komitmen keamanan', 'Komitmen Keamanan SAAS CORE', 190),
            'landing_quote_fallback_role' => $text('trust', 'Role komitmen keamanan', 'Keamanan enterprise · isolasi penuh', 190),

            // Pricing
            'pricing_title' => $text('pricing', 'Judul bagian harga', 'Paket Berlangganan Fleksibel', 190),
            'pricing_subtitle' => $area('pricing', 'Subjudul bagian harga', 'Pilih paket sesuai kebutuhan. Harga diambil langsung dari katalog billing SAAS CORE.', '', 500),
            'landing_plan_levels' => $area('pricing', 'Mapping label level paket', "starter|Starter|Bisnis baru\npro|Growth|Paling Direkomendasikan\nbusiness|Business|Operasional kompleks\nenterprise|Enterprise|Perusahaan & jaringan", 'Format: slug|level|tag. Harga & fitur tetap dari katalog billing.', 2000),
            'enterprise_title' => $text('pricing', 'Nama paket Enterprise', 'Enterprise', 190),
            'enterprise_tag' => $text('pricing', 'Tag paket Enterprise', 'Perusahaan & jaringan', 190),
            'enterprise_description' => $area('pricing', 'Deskripsi paket Enterprise', 'Untuk perusahaan dan jaringan bisnis besar dengan kebutuhan khusus.', '', 500),
            'enterprise_features' => $area('pricing', 'Fitur paket Enterprise', "Seluruh aplikasi yang tersedia di SAAS CORE\nDatabase independen setiap aplikasi & tenant\nKonfigurasi dan branding khusus\nIntegrasi khusus dan SLA sesuai kontrak\nDukungan implementasi serta backup terkelola", 'Satu baris satu fitur.', 2500),

            // Addons / insights / testimonials
            'landing_addons_eyebrow' => $text('addons', 'Eyebrow add-on', 'Add-on Berbayar', 120),
            'landing_addons_title' => $text('addons', 'Judul add-on', 'Tambah Kapasitas Tanpa Upgrade Seluruh Paket', 190),
            'landing_addons_subtitle' => $area('addons', 'Subjudul add-on', 'Add-on dikelola dari katalog billing dan dapat dibeli terpisah sesuai kebutuhan.', '', 500),
            'landing_insights_eyebrow' => $text('addons', 'Eyebrow wawasan', 'Wawasan', 120),
            'landing_insights_title' => $text('addons', 'Judul wawasan', 'Artikel & Update SAAS CORE', 190),
            'landing_insights_subtitle' => $area('addons', 'Subjudul wawasan', 'Konten yang dipublikasikan melalui CMS.', '', 500),
            'landing_testimonials_eyebrow' => $text('addons', 'Eyebrow testimoni', 'Testimoni', 120),
            'landing_testimonials_title' => $text('addons', 'Judul testimoni', 'Dipercaya oleh Bisnis', 190),

            // FAQ / contact
            'landing_faq_eyebrow' => $text('faq', 'Eyebrow FAQ', 'FAQ', 120),
            'landing_faq_title' => $text('faq', 'Judul FAQ', 'Pertanyaan yang Sering Diajukan', 190),
            'landing_contact_title' => $text('faq', 'Judul halaman kontak', 'Hubungi Tim SAAS CORE', 190),
            'landing_contact_subtitle' => $area('faq', 'Subjudul halaman kontak', 'Pesan Anda tercatat di pipeline leads CMS dan ditindaklanjuti oleh tim kami.', '', 500),
            'landing_contact_info_title' => $text('faq', 'Judul kartu info kontak', 'Konsultasi & Demo', 190),
            'landing_contact_info_desc' => $area('faq', 'Deskripsi kartu info kontak', 'Ceritakan kebutuhan bisnis, jumlah cabang, atau aplikasi yang ingin Anda gunakan.', '', 500),

            // CTA / footer
            'landing_cta_title' => $text('cta', 'Judul CTA akhir', 'Mulai Kelola Bisnis Anda dengan {site_name}', 190),
            'landing_cta_subtitle' => $area('cta', 'Subjudul CTA akhir', 'Satu platform untuk seluruh operasional bisnis Anda.', '', 500),
            'landing_cta_primary' => $text('cta', 'Label CTA akhir utama', 'Mulai Gratis', 120),
            'landing_cta_secondary' => $text('cta', 'Label CTA akhir sekunder', 'Lihat Harga', 120),
            'landing_cta_contact' => $text('cta', 'Label CTA kontak', 'Konsultasi', 120),
            'landing_footer_description' => $area('cta', 'Deskripsi footer', 'Platform SaaS terdepan untuk ekosistem bisnis dengan database terisolasi per tenant.', '', 500),
            'landing_footer_products_title' => $text('cta', 'Judul kolom produk footer', 'Produk Kami', 120),
            'landing_footer_company_title' => $text('cta', 'Judul kolom perusahaan footer', 'Perusahaan', 120),
            'landing_footer_support_title' => $text('cta', 'Judul kolom dukungan footer', 'Dukungan', 120),
            'landing_footer_social_title' => $text('cta', 'Judul kolom sosial footer', 'Ikuti Kami', 120),
            'landing_newsletter_title' => $text('cta', 'Judul newsletter footer', 'Berlangganan Newsletter', 190),
            'landing_newsletter_text' => $area('cta', 'Teks newsletter footer', 'Dapatkan info produk, fitur, dan tips bisnis terbaru.', '', 500),
        ];
    }

    /** @return array<string,string> */
    public function defaults(): array
    {
        return collect($this->fields())->mapWithKeys(fn ($def, $key) => [$key => (string) $def['default']])->all();
    }

    /** @return array<string,array{label:string,fields:array<string,array<string,mixed>>}> */
    public function groupedFields(): array
    {
        $out = [];
        foreach (self::GROUPS as $group => $label) {
            $out[$group] = ['label' => $label, 'fields' => []];
        }
        foreach ($this->fields() as $key => $def) {
            $out[$def['group']]['fields'][$key] = $def;
        }

        return array_filter($out, fn ($g) => $g['fields'] !== []);
    }

    /**
     * @param  array<string,string>|null  $stored  hasil SaasCmsSetting::pluck('value','key')
     * @param  string|null  $siteNameOverride  nama brand runtime (custom domain white-label)
     * @return array<string,mixed>
     */
    public function resolve(?array $stored = null, ?string $siteNameOverride = null): array
    {
        $stored ??= SaasCmsSetting::pluck('value', 'key')->all();
        $override = $siteNameOverride !== null ? trim($siteNameOverride) : '';
        $siteName = $override !== '' ? $override : (trim((string) ($stored['site_name'] ?? '')) ?: 'SAAS CORE');
        $replaceLiteral = $override !== '' && strcasecmp($override, 'SAAS CORE') !== 0;

        $values = [];
        foreach ($this->fields() as $key => $def) {
            $storedValue = $stored[$key] ?? null;
            $value = ($storedValue !== null && trim((string) $storedValue) !== '')
                ? trim((string) $storedValue)
                : (string) $def['default'];
            $value = str_replace('{site_name}', $siteName, $value);
            if ($replaceLiteral) {
                $value = str_replace(['SAAS CORE', 'SaaS Core'], $siteName, $value);
            }
            $values[$key] = $value;
        }

        $template = strtolower(trim((string) ($stored['landing_template'] ?? 'mockup')));
        if (! array_key_exists($template, self::TEMPLATES)) {
            $template = 'mockup';
        }

        $planLevels = [];
        foreach ($this->parseLinePairs($values['landing_plan_levels']) as $parts) {
            if (count($parts) >= 2) {
                $slug = strtolower($parts[0]);
                $planLevels[$slug] = ['level' => $parts[1], 'tag' => $parts[2] ?? 'Paket aplikasi'];
            }
        }
        if ($planLevels === []) {
            $planLevels = [
                'starter' => ['level' => 'Starter', 'tag' => 'Bisnis baru'],
                'pro' => ['level' => 'Growth', 'tag' => 'Paling Direkomendasikan'],
                'business' => ['level' => 'Business', 'tag' => 'Operasional kompleks'],
                'enterprise' => ['level' => 'Enterprise', 'tag' => 'Perusahaan & jaringan'],
            ];
        }

        $productSubtitles = [];
        foreach (preg_split('/\r\n|\r|\n/', $values['landing_product_subtitles']) ?: [] as $line) {
            if (! str_contains($line, '=')) {
                continue;
            }
            [$slug, $subtitle] = array_map('trim', explode('=', $line, 2));
            if ($slug !== '' && $subtitle !== '') {
                $productSubtitles[strtolower($slug)] = $subtitle;
            }
        }

        return [
            'template' => $template,
            'site_name' => $siteName,
            'values' => $values,
            'checks' => $this->parseIconLines($values['landing_checks'], 'bi-check-lg'),
            'product_subtitles' => $productSubtitles,
            'arch_points' => $this->parseIconLines($values['landing_arch_points'], 'bi-check-lg'),
            'features' => $this->parseIconLines($values['landing_features'], 'bi-stars'),
            'industries' => $this->parseIconLines($values['landing_industries'], 'bi-grid'),
            'plan_levels' => $planLevels,
            'enterprise_features' => $this->parseTextLines($values['enterprise_features']),
            'custom_sections' => array_values(array_filter(
                $this->normalizeSections($this->decodeSections($stored['landing_custom_sections'] ?? null)),
                fn (array $section) => $section['active']
            )),
        ];
    }

    /**
     * Daftar section kustom tersimpan (semua status, untuk editor CMS).
     *
     * @param  array<string,string>|null  $stored
     * @return list<array{id:string,title:string,body:string,style:string,align:string,active:bool}>
     */
    public function sections(?array $stored = null): array
    {
        $stored ??= SaasCmsSetting::pluck('value', 'key')->all();

        return $this->normalizeSections($this->decodeSections($stored['landing_custom_sections'] ?? null));
    }

    /** @param array<int,array<string,mixed>> $rows */
    public function saveSections(array $rows): void
    {
        $sections = array_values(array_filter(
            $this->normalizeSections($rows),
            fn (array $section) => $section['title'] !== '' || trim(strip_tags($section['body'])) !== '' || trim($section['body']) !== ''
        ));
        if ($sections === []) {
            SaasCmsSetting::where('key', 'landing_custom_sections')->delete();

            return;
        }
        SaasCmsSetting::updateOrCreate(
            ['key' => 'landing_custom_sections'],
            ['value' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );
    }

    /** @return list<array<string,mixed>> */
    private function decodeSections(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<int,mixed>  $rows
     * @return list<array{id:string,title:string,body:string,style:string,align:string,active:bool}>
     */
    private function normalizeSections(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = Str::limit(trim(strip_tags((string) ($row['title'] ?? ''))), 190, '');
            $body = (string) ($this->cms->sanitize(trim((string) ($row['body'] ?? ''))) ?? '');
            if ($title === '' && trim($body) === '') {
                continue;
            }
            $rawId = (string) ($row['id'] ?? '');
            $style = (string) ($row['style'] ?? 'light');
            $align = (string) ($row['align'] ?? 'left');
            $out[] = [
                'id' => preg_match('/^[A-Za-z0-9_-]{6,64}$/', $rawId) ? $rawId : (string) Str::uuid(),
                'title' => $title,
                'body' => $body,
                'style' => array_key_exists($style, self::SECTION_STYLES) ? $style : 'light',
                'align' => array_key_exists($align, self::SECTION_ALIGNS) ? $align : 'left',
                'active' => array_key_exists('active', $row) ? (bool) $row['active'] : true,
            ];
        }

        return $out;
    }

    /**
     * Simpan hanya field landing yang dikenal. Nilai kosong menghapus override
     * sehingga field kembali memakai default template.
     *
     * @param  array<string,mixed>  $data
     */
    public function save(array $data): void
    {
        $allowed = array_merge(['landing_template'], array_keys($this->fields()));
        foreach ($allowed as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            $value = $value === null ? '' : trim((string) $value);
            if ($value === '') {
                SaasCmsSetting::where('key', $key)->delete();
                continue;
            }
            SaasCmsSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    public function reset(): void
    {
        SaasCmsSetting::whereIn('key', array_merge(['landing_template', 'landing_custom_sections'], array_keys($this->fields())))->delete();
    }

    /** @return list<list<string>> */
    private function parseLinePairs(string $value): array
    {
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $rows[] = array_map('trim', explode('|', $line));
        }

        return $rows;
    }

    /** @return list<array{icon:string,text:string}> */
    private function parseIconLines(string $value, string $defaultIcon): array
    {
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) === 2 && preg_match('/^bi-[a-z0-9-]+$/i', $parts[0]) && $parts[1] !== '') {
                $rows[] = ['icon' => $parts[0], 'text' => $parts[1]];
            } else {
                $rows[] = ['icon' => $defaultIcon, 'text' => $line];
            }
        }

        return $rows;
    }

    /** @return list<string> */
    private function parseTextLines(string $value): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
        if (count($lines) === 1 && str_contains($lines[0], '|')) {
            $lines = explode('|', $lines[0]);
        }

        return array_values(array_filter(array_map('trim', $lines), fn ($v) => $v !== ''));
    }
}
