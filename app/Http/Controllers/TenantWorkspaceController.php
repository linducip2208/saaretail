<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Saas\CompanyApiKey;
use App\Models\Saas\CompanyWebhook;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Plan;
use App\Models\Saas\PlanAddon;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\SaasNotification;
use App\Models\Saas\SaasNotificationPreference;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionRequest;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantAddon;
use App\Models\Saas\TenantMembership;
use App\Models\Saas\UsageMetric;
use App\Models\User;
use App\Services\Saas\CentralAuthService;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantPlanService;
use App\Services\Saas\WhiteLabelService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tenant Dashboard SaaS (/app/workspace): kontrol panel perusahaan untuk
 * profil ringkas, cabang, produk/entitlement, langganan, dan pemakaian.
 * Berjalan di database tenant yang di-switch middleware sesi; metadata
 * SaaS dibaca dari koneksi central (SaasModel).
 */
class TenantWorkspaceController extends Controller
{
    public function __construct(
        private ProductRegistryService $products,
        private EntitlementService $entitlements,
    ) {}

    private function tenant(): ?Tenant
    {
        return TenantContext::get() ?? request()->attributes->get('tenant');
    }

    private function membershipRole(Tenant $tenant): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $global = GlobalUser::where('email', strtolower((string) $user->email))->first();
        if (! $global) {
            return null;
        }
        return TenantMembership::where('tenant_id', $tenant->getKey())
            ->where('global_user_id', $global->getKey())
            ->where('active', true)
            ->value('role');
    }

    private function isManager(Tenant $tenant): bool
    {
        $role = strtolower((string) ($this->membershipRole($tenant) ?: auth()->user()?->role));
        return in_array($role, ['owner', 'admin', 'manager'], true);
    }

    private function guardTenant(): Tenant|\Illuminate\Http\RedirectResponse
    {
        $tenant = $this->tenant();
        if (! $tenant) {
            $hasTenants = false;
            try {
                $hasTenants = Tenant::query()->exists();
            } catch (\Throwable) {
                // Instalasi single-DB legacy: tabel central belum ada.
                $hasTenants = false;
            }
            if ($hasTenants) {
                return redirect('/pilih-toko')->withErrors(['tenant' => 'Pilih toko terlebih dahulu.']);
            }
            return redirect('/app')->withErrors(['tenant' => 'Dashboard SaaS hanya tersedia dalam konteks tenant.']);
        }

        return $tenant;
    }

    public function index()
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }

        $subscription = $tenant->activeSubscription;
        $subscription?->load('plan');
        $products = $this->products->productsForTenant($tenant);
        $branches = Outlet::orderBy('name')->get();
        $branchMap = DB::table('outlet_products')->get()
            ->groupBy('outlet_id')
            ->map(fn ($rows) => $rows->where('active', true)->pluck('product_slug')->values()->all())
            ->all();
        $invoices = $subscription
            ? SubscriptionInvoice::where('subscription_id', $subscription->getKey())->latest()->limit(10)->get()
            : collect();
        $report = $this->entitlements->usageReport($tenant);
        $globalUser = null;
        try {
            $globalUser = auth()->user()
                ? GlobalUser::where('email', strtolower((string) auth()->user()->email))->first()
                : null;
        } catch (\Throwable) {
            $globalUser = null;
        }
        $prefEvents = ['trial.ending', 'invoice.created', 'payment.received', 'subscription.expired', 'support.reply'];
        $prefChannels = ['in_app', 'email'];
        $preferences = $globalUser
            ? SaasNotificationPreference::where('user_type', 'global')->where('user_id', $globalUser->getKey())->get()
                ->keyBy(fn ($p) => $p->event.'|'.$p->channel)
            : collect();
        $whiteLabel = app(WhiteLabelService::class);
        $brandingProfile = $whiteLabel->ensureTenantProfile($tenant);
        $branding = $whiteLabel->brandForTenant($tenant);
        $blueprintService = app(\App\Services\Saas\ProductBlueprintService::class);
        $productBlueprints = collect();
        foreach ($products as $product) {
            if ($product->getAttribute('entitled')) {
                $productBlueprints->put($product->slug, $blueprintService->publicPayload($product));
            }
        }

        return view('app.pages.workspace', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'plan' => $subscription?->plan,
            'products' => $products,
            'plans' => Plan::where('active', true)->orderBy('price_monthly')->get(),
            'branches' => $branches,
            'branchMap' => $branchMap,
            'invoices' => $invoices,
            'report' => $report,
            'userCount' => User::count(),
            'isManager' => $this->isManager($tenant),
            'membershipRole' => $this->membershipRole($tenant),
            'requests' => SubscriptionRequest::with('plan')->where('tenant_id', $tenant->getKey())->latest('id')->limit(10)->get(),
            'notifications' => SaasNotification::where('tenant_id', $tenant->getKey())->where('channel', 'in_app')->latest('id')->limit(10)->get(),
            'wallet' => app(\App\Services\Saas\WalletService::class)->wallet($tenant),
            'walletTransactions' => \App\Models\Saas\TenantWalletTransaction::where('tenant_id', $tenant->getKey())->latest('id')->limit(10)->get(),
            'globalUser' => $globalUser,
            'prefEvents' => $prefEvents,
            'prefChannels' => $prefChannels,
            'preferences' => $preferences,
            'addons' => PlanAddon::where('active', true)->orderBy('name')->get(),
            'tenantAddons' => TenantAddon::with('addon')->where('tenant_id', $tenant->getKey())->where('status', 'active')->get(),
            'apiUsage' => (int) cache()->get('api-quota:'.$tenant->getKey().':'.now()->format('Ym'), 0),
            'usageMetrics' => UsageMetric::where('tenant_id', $tenant->getKey())->orderByDesc('period')->limit(6)->get(),
            'productTenants' => ProductTenant::with('product')->where('tenant_id', $tenant->getKey())->orderBy('id')->get(),
            'webhooks' => CompanyWebhook::where('tenant_id', $tenant->getKey())->latest('id')->get(),
            'apiKeys' => CompanyApiKey::where('tenant_id', $tenant->getKey())->latest('id')->get(),
            'branding' => $branding,
            'brandingProfile' => $brandingProfile,
            'productBlueprints' => $productBlueprints,
            'warehouses' => \App\Models\Warehouse::with('outlet')->orderBy('outlet_id')->orderBy('name')->get(),
        ]);
    }

    public function storeWarehouse(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat menambah gudang/lokasi kerja.');
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'name' => 'required|string|max:190',
            'code' => 'required|string|max:60|unique:warehouses,code',
            'type' => 'required|in:warehouse,work_area,storage',
            'address' => 'nullable|string|max:500',
            'location_notes' => 'nullable|string|max:500',
        ]);
        $warehouse = \App\Models\Warehouse::create($data + ['active' => $request->boolean('active', true)]);
        app(CentralAuthService::class)->audit(auth()->id(), 'company.warehouse_created', 'Lokasi '.$warehouse->code.' ditambahkan.', $request->ip(), $tenant->getKey());

        return back()->with('success', 'Lokasi/gudang ditambahkan.');
    }

    public function updateCompanyProfile(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengubah profil perusahaan.');
        $data = $request->validate([
            'company_name' => 'required|string|max:190',
            'legal_name' => 'nullable|string|max:190',
            'tax_id' => 'nullable|string|max:60',
            'business_type' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:60',
            'website_url' => 'nullable|url|max:255',
            'address' => 'nullable|string|max:500',
            'province' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'district' => 'nullable|string|max:120',
            'postal_code' => 'nullable|string|max:20',
            'timezone' => 'nullable|string|max:60',
            'billing_email' => 'nullable|email|max:190',
            'billing_address' => 'nullable|string|max:500',
        ]);
        $data['timezone'] = ($data['timezone'] ?? null) ?: 'Asia/Jakarta';
        $tenant->update($data);
        app(CentralAuthService::class)->audit(auth()->id(), 'company.profile_updated', 'Profil perusahaan diperbarui.', $request->ip(), $tenant->getKey());

        return back()->with('success', 'Profil perusahaan disimpan.');
    }

    public function updateBranding(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengubah white-label.');
        $whiteLabel = app(WhiteLabelService::class);
        $data = $request->validate([
            'display_name' => 'nullable|string|max:190',
            'logo_url' => 'nullable|string|max:500',
            'favicon_url' => 'nullable|string|max:500',
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'email_from_name' => 'nullable|string|max:190',
            'email_from_address' => 'nullable|email|max:190',
            'email_footer' => 'nullable|string|max:2000',
            'invoice_prefix' => 'nullable|string|max:20',
            'custom_domain' => ['nullable', 'string', 'max:190', function ($attr, $value, $fail) use ($whiteLabel) {
                if ($value !== null && $value !== '' && ! $whiteLabel->isValidDomain((string) $value)) {
                    $fail('Format domain tidak valid.');
                }
            }],
        ]);
        $profile = $whiteLabel->ensureTenantProfile($tenant);
        $oldDomain = $profile->custom_domain;
        $newDomain = isset($data['custom_domain']) && trim((string) $data['custom_domain']) !== ''
            ? strtolower(trim($data['custom_domain'])) : null;
        $profile->fill([
            'display_name' => $data['display_name'] ?? null,
            'logo_url' => $data['logo_url'] ?? null,
            'favicon_url' => $data['favicon_url'] ?? null,
            'primary_color' => $data['primary_color'] ?? null,
            'secondary_color' => $data['secondary_color'] ?? null,
            'accent_color' => $data['accent_color'] ?? null,
            'email_from_name' => $data['email_from_name'] ?? null,
            'email_from_address' => $data['email_from_address'] ?? null,
            'email_footer' => $data['email_footer'] ?? null,
            'invoice_prefix' => $data['invoice_prefix'] ?? null,
            'custom_domain' => $newDomain,
            'hide_platform_branding' => $request->boolean('hide_platform_branding'),
            'active' => $request->boolean('active', true),
        ]);
        $profile->save();
        if ($newDomain !== $oldDomain) {
            if ($newDomain) {
                $whiteLabel->issueToken($profile);
            } else {
                $profile->update(['domain_token' => null, 'domain_verified_at' => null]);
            }
        }
        app(CentralAuthService::class)->audit(auth()->id(), 'company.branding_updated', 'Profil white-label diperbarui.', $request->ip(), $tenant->getKey());

        return back()->with('success', 'Profil white-label disimpan.');
    }

    public function verifyBrandingDomain(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat memverifikasi domain.');
        $whiteLabel = app(WhiteLabelService::class);
        $profile = $whiteLabel->ensureTenantProfile($tenant);
        if (empty($profile->custom_domain)) {
            return back()->withErrors(['custom_domain' => 'Isi custom domain terlebih dahulu.']);
        }
        if (empty($profile->domain_token)) {
            $whiteLabel->issueToken($profile);
            $profile->refresh();
        }
        $ok = $whiteLabel->verifyDomain($profile);
        app(CentralAuthService::class)->audit(auth()->id(), 'company.domain_verify', 'Verifikasi domain '.$profile->custom_domain.': '.($ok ? 'ok' : 'gagal').'.', $request->ip(), $tenant->getKey());

        return back()->with($ok ? 'success' : 'error', $ok ? 'Domain terverifikasi.' : 'TXT record verifikasi belum ditemukan.');
    }

    public function storeWebhook(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengelola webhook.');
        $data = $request->validate([
            'url' => 'required|url|max:500',
            'events' => 'nullable|string|max:1000',
        ]);
        $events = isset($data['events']) && trim((string) $data['events']) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $data['events']))))
            : null;
        $secret = 'whsec_'.\Illuminate\Support\Str::random(48);
        $webhook = CompanyWebhook::create([
            'tenant_id' => $tenant->getKey(),
            'url' => $data['url'],
            'secret_enc' => \Illuminate\Support\Facades\Crypt::encryptString($secret),
            'events' => $events,
            'active' => true,
        ]);
        app(CentralAuthService::class)->audit(auth()->id(), 'company.webhook_created', 'Webhook #'.$webhook->getKey().' dibuat.', $request->ip(), $tenant->getKey());

        return back()->with('success', 'Webhook ditambahkan. Simpan secret berikut sekarang, hanya ditampilkan sekali.')
            ->with('webhook_secret_plain', $secret);
    }

    public function rotateWebhook(Request $request, CompanyWebhook $webhook)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($webhook->tenant_id === $tenant->getKey(), 404);
        abort_unless($this->isManager($tenant), 403);

        $secret = 'whsec_'.\Illuminate\Support\Str::random(48);
        $webhook->update(['secret_enc' => \Illuminate\Support\Facades\Crypt::encryptString($secret)]);
        app(CentralAuthService::class)->audit(
            auth()->id(), 'company.webhook_secret_rotated',
            'Secret webhook #'.$webhook->getKey().' dirotasi.', $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Secret webhook dirotasi. Simpan secret berikut sekarang, hanya ditampilkan sekali.')
            ->with('webhook_secret_plain', $secret);
    }

    public function toggleWebhook(CompanyWebhook $webhook)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($webhook->tenant_id === $tenant->getKey(), 404);
        abort_unless($this->isManager($tenant), 403);
        $webhook->update(['active' => ! $webhook->active]);

        return back()->with('success', 'Status webhook diperbarui.');
    }

    public function destroyWebhook(CompanyWebhook $webhook)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($webhook->tenant_id === $tenant->getKey(), 404);
        abort_unless($this->isManager($tenant), 403);
        $webhook->delete();

        return back()->with('success', 'Webhook dihapus.');
    }

    public function storeApiKey(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat membuat API key.');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'rate_limit_per_minute' => 'nullable|integer|min:1|max:10000',
        ]);
        $plain = 'sk_live_'.bin2hex(random_bytes(24));
        $key = CompanyApiKey::create([
            'tenant_id' => $tenant->getKey(),
            'name' => $data['name'],
            'key_prefix' => substr($plain, 0, 14),
            'key_hash' => hash('sha256', $plain),
            'abilities' => ['*'],
            'rate_limit_per_minute' => $data['rate_limit_per_minute'] ?? null,
        ]);
        app(CentralAuthService::class)->audit(auth()->id(), 'company.api_key_created', 'API key #'.$key->getKey().' ('.$key->key_prefix.'…) dibuat.', $request->ip(), $tenant->getKey());

        return back()->with('success', 'API key dibuat. Simpan sekarang, hanya ditampilkan sekali.')->with('api_key_plain', $plain);
    }

    public function revokeApiKey(CompanyApiKey $apiKey)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($apiKey->tenant_id === $tenant->getKey(), 404);
        abort_unless($this->isManager($tenant), 403);
        $apiKey->update(['revoked_at' => now()]);

        return back()->with('success', 'API key dicabut.');
    }

    public function provisionProductTenant(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat provisioning product tenant.');
        $model = \App\Models\Saas\Product::where('slug', strtolower($product))->firstOrFail();
        if (! $this->entitlements->hasProduct($tenant, $model->slug)) {
            return back()->withErrors(['product' => 'Aktifkan produk terlebih dahulu sebelum provisioning product tenant.']);
        }
        $pt = app(\App\Services\Saas\ProductTenantProvisioner::class)->create($tenant, $model);
        app(CentralAuthService::class)->audit(
            auth()->id(), 'product_tenant.provision_requested',
            'Provisioning product tenant '.$pt->slug.' ('.$model->slug.').',
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Provisioning product tenant '.$model->name.' dijadwalkan.');
    }

    public function checkout(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat melakukan checkout plan.');
        $data = $request->validate([
            'plan_slug' => 'required|exists:central.plans,slug',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'note' => 'nullable|string|max:500',
        ]);
        $plan = Plan::where('slug', $data['plan_slug'])->firstOrFail();
        $result = app(\App\Services\Saas\SubscriptionService::class)->createCheckoutInvoice(
            $tenant, $plan, $data['billing_cycle'], auth()->id(), $data['note'] ?? ''
        );
        if ($result['invoice']) {
            app(CentralAuthService::class)->audit(
                auth()->id(), 'subscription.checkout_invoice',
                'Invoice checkout '.$result['invoice']->number.' dibuat untuk plan '.$plan->name.'.',
                $request->ip(), $tenant->getKey()
            );
            return back()->with('success', 'Invoice '.$result['invoice']->number.' sebesar Rp'.number_format($result['invoice']->amount).' dibuat. Plan aktif setelah pembayaran terverifikasi.');
        }
        app(CentralAuthService::class)->audit(
            auth()->id(), 'subscription.checkout_prorated', 'Checkout plan '.$plan->name.' memakai kredit prorasi.',
            $request->ip(), $tenant->getKey()
        );
        return back()->with('success', 'Plan '.$plan->name.' langsung dipindahkan menggunakan kredit prorasi.');
    }

    public function requestPlan(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengajukan perubahan langganan.');
        $data = $request->validate([
            'type' => 'required|in:upgrade,downgrade,renew,cancel,addon',
            'plan_slug' => 'nullable|required_if:type,upgrade,downgrade|exists:central.plans,slug',
            'addon_slug' => 'nullable|required_if:type,addon|exists:central.plan_addons,code',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'note' => 'nullable|string|max:500',
        ]);
        $plan = ! empty($data['plan_slug']) ? Plan::where('slug', $data['plan_slug'])->first() : null;
        $addon = ! empty($data['addon_slug']) ? PlanAddon::where('code', $data['addon_slug'])->first() : null;
        $req = SubscriptionRequest::create([
            'tenant_id' => $tenant->getKey(),
            'type' => $data['type'],
            'plan_id' => $plan?->getKey(),
            'addon_id' => $addon?->getKey(),
            'billing_cycle' => $data['billing_cycle'] ?? 'monthly',
            'note' => $data['note'] ?? null,
            'status' => 'pending',
        ]);
        app(CentralAuthService::class)->audit(
            auth()->id(), 'subscription.requested', 'Permintaan '.$req->type.' (#'.$req->getKey().') diajukan.',
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Permintaan langganan dikirim ke admin.');
    }

    public function purchaseAddon(Request $request, TenantPlanService $plans)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat membeli add-on.');
        $data = $request->validate([
            'addon_code' => 'required|string|exists:central.plan_addons,code',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
        ]);
        try {
            $result = $plans->purchaseAddon($tenant, $data['addon_code'], $data['billing_cycle'] ?? 'monthly', auth()->id());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        app(CentralAuthService::class)->audit(
            auth()->id(), 'tenant.addon_purchased',
            'Add-on '.$result['addon']->addon?->name.' aktif sampai '.$result['expires_at']->toDateString()
                .($result['invoice'] ? ' (invoice '.$result['invoice']->number.' lunas wallet).' : '.'),
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Add-on '.$result['addon']->addon?->name.' aktif sampai '.$result['expires_at']->toDateString()
            .($result['invoice'] ? ' — invoice '.$result['invoice']->number.' lunas dari saldo wallet.' : '.').'.');
    }

    public function updateNotificationPreferences(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        $global = auth()->user()
            ? GlobalUser::where('email', strtolower((string) auth()->user()->email))->first()
            : null;
        if (! $global) {
            return back()->withErrors(['preferences' => 'Identitas pusat tidak ditemukan.']);
        }
        $prefs = (array) $request->input('prefs', []);
        foreach (['trial.ending', 'invoice.created', 'payment.received', 'subscription.expired', 'support.reply'] as $event) {
            foreach (['in_app', 'email'] as $channel) {
                $enabled = (bool) ($prefs[$event][$channel] ?? false);
                SaasNotificationPreference::updateOrCreate(
                    ['user_type' => 'global', 'user_id' => $global->getKey(), 'event' => $event, 'channel' => $channel],
                    ['enabled' => $enabled]
                );
            }
        }

        return back()->with('success', 'Preferensi notifikasi disimpan.');
    }

    public function activateProduct(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengelola produk.');
        $ent = $this->products->activate($tenant, $product, 'manual');
        app(CentralAuthService::class)->audit(
            auth()->id(), 'tenant.product_activated', "Produk {$product} diaktifkan dari Tenant Dashboard.",
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Produk '.$product.' aktif ('.$ent->status.').');
    }

    public function deactivateProduct(Request $request, string $product)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengelola produk.');
        if ($product === 'pos-retail') {
            return back()->withErrors(['product' => 'POS Retail adalah aplikasi utama dan tidak dapat dinonaktifkan dari sini.']);
        }
        $this->products->deactivate($tenant, $product);
        app(CentralAuthService::class)->audit(
            auth()->id(), 'tenant.product_deactivated', "Produk {$product} dinonaktifkan dari Tenant Dashboard.",
            $request->ip(), $tenant->getKey()
        );

        return back()->with('success', 'Produk '.$product.' dinonaktifkan.');
    }

    public function storeBranch(Request $request)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat menambah cabang.');
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:40|unique:outlets,code',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:40',
            'province' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'district' => 'nullable|string|max:120',
            'postal_code' => 'nullable|string|max:20',
            'timezone' => 'nullable|string|max:60',
            'location_notes' => 'nullable|string|max:500',
        ]);
        $data['timezone'] = ($data['timezone'] ?? null) ?: ($tenant->timezone ?: 'Asia/Jakarta');
        $count = Outlet::count();
        if (! $this->entitlements->canAddOutlet($tenant, $count)) {
            return back()->withErrors(['branch' => 'Batas jumlah cabang plan tercapai. Upgrade plan untuk menambah cabang.']);
        }
        $outlet = Outlet::create($data + ['active' => true]);
        DB::table('outlet_products')->insertOrIgnore([
            'outlet_id' => $outlet->getKey(), 'product_slug' => 'pos-retail',
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Cabang '.$outlet->name.' ditambahkan.');
    }

    public function updateBranchProducts(Request $request, $outlet)
    {
        $tenant = $this->guardTenant();
        if ($tenant instanceof \Illuminate\Http\RedirectResponse) {
            return $tenant;
        }
        abort_unless($this->isManager($tenant), 403, 'Hanya owner/admin yang dapat mengatur produk cabang.');
        $outlet = Outlet::findOrFail($outlet);
        $data = $request->validate([
            'product_slugs' => 'nullable|array',
            'product_slugs.*' => 'string|max:60',
        ]);
        $entitled = $this->products->entitledProducts($tenant)->pluck('slug')->all();
        $requested = array_values(array_intersect($data['product_slugs'] ?? [], $entitled));
        DB::transaction(function () use ($outlet, $requested) {
            DB::table('outlet_products')->where('outlet_id', $outlet->getKey())->delete();
            foreach ($requested as $slug) {
                DB::table('outlet_products')->insert([
                    'outlet_id' => $outlet->getKey(), 'product_slug' => $slug,
                    'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Mapping produk cabang disimpan.');
    }
}
