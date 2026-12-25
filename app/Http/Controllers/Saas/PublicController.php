<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductTenantProvisioner;
use App\Services\Saas\TenantPlanService;
use App\Services\Saas\TenantProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class PublicController extends Controller
{
    public function registerForm(Request $request, \App\Services\Saas\TenantPlanService $productPlans)
    {
        $productPlans->ensureDefaults();
        $products = \App\Models\Saas\Product::where('is_tenant_product', true)
            ->whereIn('status', ['published', 'active'])->orderBy('sort_order')->get();
        $selectedProduct = strtolower((string) $request->query('product', 'pos-retail'));
        if (! $products->contains('slug', $selectedProduct)) {
            $selectedProduct = $products->first()?->slug ?? '';
        }
        $selectedPlan = strtolower((string) $request->query('plan', 'starter'));
        $selectedCycle = strtolower((string) $request->query('cycle', 'monthly'));
        if (! in_array($selectedCycle, \App\Services\Saas\TenantPlanService::CYCLES, true)) {
            $selectedCycle = 'monthly';
        }

        return view('saas.register', [
            'plans' => Plan::where('active', true)->orderBy('price_monthly')->get(),
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'selectedPlan' => $selectedPlan,
            'selectedCycle' => $selectedCycle,
        ]);
    }

    public function register(Request $request, TenantProvisioner $provisioner)
    {
        // Anti-spam ringan tanpa layanan eksternal: honeypot field + time-trap.
        if ($request->filled('website')) {
            throw ValidationException::withMessages(['company_name' => 'Registrasi ditolak.']);
        }
        $formToken = (string) $request->input('_form_token', '');
        if ($formToken !== '') {
            try {
                $startedAt = (int) \Illuminate\Support\Facades\Crypt::decryptString($formToken);
            } catch (\Throwable) {
                $startedAt = 0;
            }
            if ($startedAt <= 0 || now()->timestamp - $startedAt < 2) {
                throw ValidationException::withMessages(['company_name' => 'Formulir terlalu cepat dikirim. Muat ulang halaman lalu coba lagi.']);
            }
        }

        $request->merge(['slug' => strtolower(trim((string) $request->input('slug', '')))]);
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'slug' => [
                'required', 'string', 'max:32', 'unique:central.tenants,slug',
                'regex:/^[a-z0-9][a-z0-9_]{2,31}$/',
            ],
            'owner_name' => 'required|string|max:150',
            'owner_email' => 'required|email|max:190',
            'password' => 'required|string|min:8|max:100',
            'plan_slug' => 'required|exists:central.plans,slug',
            'product_slug' => 'nullable|exists:central.saas_products,slug',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'ref' => 'nullable|string|max:40',
            'reseller_code' => 'nullable|string|max:40',
        ], [
            'slug.regex' => 'Alamat Toko hanya huruf kecil/angka/underscore, 3-32 karakter, diawali huruf/angka.',
        ], [
            'slug' => 'Alamat Toko (subdomain)',
            'company_name' => 'Nama perusahaan',
            'owner_name' => 'Nama pemilik',
            'owner_email' => 'Email pemilik',
            'plan_slug' => 'Paket langganan',
            'product_slug' => 'Aplikasi pertama',
        ]);

        $tenant = DB::transaction(function () use ($data, $provisioner) {
            $role = SaasRole::firstOrCreate(['slug' => 'customer'], ['name' => 'Pelanggan SaaS']);
            $user = SaasUser::where('email', $data['owner_email'])->first();
            if (! $user) {
                $user = SaasUser::create([
                    'name' => $data['owner_name'], 'email' => $data['owner_email'],
                    'password' => Hash::make($data['password']),
                    'saas_role_id' => $role->getKey(), 'active' => false,
                ]);
            }
            $tenant = $provisioner->createTenant(
                $data['company_name'], $data['slug'], $data['owner_email'], $data['plan_slug'],
                null, $data['billing_cycle'] ?? 'monthly'
            );
            if (! empty($data['product_slug']) && $data['product_slug'] !== 'pos-retail') {
                $registry = app(\App\Services\Saas\ProductRegistryService::class);
                $registry->ensureDefaults();
                $registry->activate($tenant, $data['product_slug'], 'trial');
            }
            $refCode = $data['reseller_code'] ?? $data['ref'] ?? null;
            if ($refCode) {
                app(\App\Services\Saas\ResellerService::class)->attribute($tenant, $refCode);
            }
            $tenant->update(['owner_saas_user_id' => $user->getKey(), 'owner_name' => $data['owner_name']]);

            // Identitas pusat: pakai ulang bila email sudah ada (cocokkan
            // password), atau buat baru. Membership owner selalu dipastikan.
            $global = \App\Models\Saas\GlobalUser::where('email', strtolower($data['owner_email']))->first();
            if ($global) {
                if (! Hash::check($data['password'], $global->password)) {
                    throw ValidationException::withMessages(['owner_email' => 'Email ini sudah terdaftar. Masuk dulu, lalu buat tenant dari dashboard.']);
                }
            } else {
                $global = \App\Models\Saas\GlobalUser::create([
                    'name' => $data['owner_name'], 'email' => strtolower($data['owner_email']),
                    'password' => $data['password'],
                ]);
            }
            \App\Models\Saas\TenantMembership::firstOrCreate(
                ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
                ['role' => 'owner', 'active' => true, 'accepted_at' => now()]
            );
            if (! $global->hasVerifiedEmail()) {
                \App\Http\Controllers\CentralVerifyController::sendVerification($global);
            }
            return $tenant;
        });

        $this->provisionSelectedProduct(
            $tenant,
            (string) ($data['product_slug'] ?? '') ?: 'pos-retail',
            (string) $data['plan_slug'],
            (string) ($data['billing_cycle'] ?? 'monthly')
        );

        $user = SaasUser::where('email', $data['owner_email'])->first();
        $url = URL::temporarySignedRoute('saas.verify', now()->addHours(24), ['id' => $user->getKey(), 'hash' => sha1($user->email)]);
        try {
            \Illuminate\Support\Facades\Mail::raw(
                'Verifikasi email SaaS Anda: '.$url,
                fn ($m) => $m->to($user->email)->subject('Verifikasi email SaaS POS Retail')
            );
        } catch (\Throwable) {
        }
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'saas_user_id' => $user->getKey(), 'action' => 'tenant.registered', 'detail' => 'Registrasi via /daftar', 'ip' => $request->ip()]);
        try {
            app(\App\Services\Saas\NotificationService::class)->dispatch('tenant.registered', [
                'tenant' => $tenant,
                'email' => $data['owner_email'],
                'title' => 'Registrasi tenant diterima',
                'body' => 'Tenant '.$tenant->company_name.' sedang diproses. Kami informasikan setelah aktif.',
                'payload' => ['tenant_id' => $tenant->getKey()],
            ]);
        } catch (\Throwable) {
        }

        return view('saas.registered', ['tenant' => $tenant]);
    }

    /**
     * Langganan produk (ProductSubscription) + provisioning ProductTenant terisolasi
     * untuk produk yang dipilih saat registrasi publik.
     *
     * Kegagalan provisioning tidak membatalkan registrasi tenant; dicatat di audit log
     * agar admin dapat retry dari panel Product Tenant.
     */
    private function provisionSelectedProduct(Tenant $tenant, string $productSlug, string $planSlug, string $cycle): void
    {
        $product = Product::where('slug', strtolower($productSlug))->where('is_tenant_product', true)->first();
        if (! $product) {
            return;
        }

        try {
            $plans = app(TenantPlanService::class);
            $plans->ensureDefaults();
            $result = $plans->subscribe($tenant->fresh(), $product->slug, $planSlug, $cycle, null, null, true);
            $subscription = $result['subscription'];

            $productTenant = null;
            if ($product->slug !== 'pos-retail') {
                $productTenant = app(ProductTenantProvisioner::class)->create($tenant->fresh(), $product);
                $productTenant->refresh();
            }

            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'action' => 'tenant.product_provisioned',
                'detail' => 'Registrasi /daftar: langganan '.$product->slug.' plan '.$subscription->plan?->name
                    .' ('.$subscription->status.'), product tenant '
                    .($productTenant ? $productTenant->status.' / '.$productTenant->database_name : 'legacy retail'),
            ]);
        } catch (\Throwable $e) {
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'action' => 'tenant.product_provisioning_failed',
                'detail' => 'Registrasi /daftar produk '.$product->slug.': '.substr($e->getMessage(), 0, 500),
            ]);
            Log::warning('Registrasi /daftar: provisioning produk gagal', [
                'tenant_id' => $tenant->getKey(),
                'product' => $product->slug,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function verify(Request $request, string $id)
    {
        $user = SaasUser::findOrFail($id);
        if (sha1($user->email) !== (string) $request->route('hash')) {
            abort(403);
        }
        $user->update(['email_verified_at' => now(), 'active' => true]);
        return view('saas.verified', ['user' => $user]);
    }
}
