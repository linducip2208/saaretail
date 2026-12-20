<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Role;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\TenantInvitation;
use App\Models\Saas\TenantMembership;
use App\Models\User;
use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\TenantMemberScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Undangan anggota toko: owner/manager mengundang via email, penerima
 * menerima lewat tautan 7 hari. Membuat membership + akun operasional.
 */
class TeamInvitationController extends Controller
{
    private function need(string $permission): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($permission), 403);
    }

    private function tenant(): \App\Models\Saas\Tenant
    {
        $tenant = \App\Support\Saas\TenantContext::get();
        // Tanpa konteks tenant (mis. sesi baru): pilih toko dulu.
        // Redirect (bukan 404) agar crawler/audit tidak menganggapnya mati.
        if (! $tenant) {
            abort(redirect('/pilih-toko')->with('status', 'Pilih toko dulu untuk mengelola undangan.'));
        }
        return $tenant;
    }

    public function index()
    {
        $this->need('create-sistem');
        $tenant = $this->tenant();
        $invites = TenantInvitation::where('tenant_id', $tenant->getKey())
            ->orderByDesc('id')->paginate(20);

        $products = app(TenantMemberScopeService::class)->productsForTenant($tenant, true);

        return view('app.pages.team-invitations', [
            'invites' => $invites,
            'roles' => Role::orderBy('name')->get(),
            'tenant' => $tenant,
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(),
            'products' => $products,
        ]);
    }

    public function store(Request $request, TenantDatabaseManager $db)
    {
        $this->need('create-sistem');
        $tenant = $this->tenant();
        $scopeService = app(TenantMemberScopeService::class);
        $allowedSlugs = $scopeService->allowedProductSlugs($tenant);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', 'exists:roles,slug'],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => ['integer', 'exists:outlets,id'],
            'product_scopes' => ['nullable', 'array'],
            'product_scopes.*' => $allowedSlugs === []
                ? ['prohibited']
                : ['string', Rule::in($allowedSlugs)],
        ]);
        $email = strtolower($data['email']);
        $outletIds = array_values(array_map('intval', $data['outlet_ids'] ?? []));
        $productScopes = $scopeService->normalizeProductScopes($data['product_scopes'] ?? [], $tenant, $data['role']);

        $db->useTenant($tenant);
        try {
            $exists = DB::connection('tenant')->table('users')->where('email', $email)->exists();
        } finally {
            $db->restoreCentral();
        }
        if ($exists) {
            return back()->withErrors(['email' => 'Email ini sudah menjadi pengguna toko.']);
        }
        $plain = Str::random(48);
        $invite = TenantInvitation::updateOrCreate(
            ['tenant_id' => $tenant->getKey(), 'email' => $email],
            [
                'role' => $data['role'],
                'token_hash' => hash('sha256', $plain),
                'invited_by' => Auth::id(),
                'expires_at' => now()->addDays(7),
                'accepted_at' => null,
                'outlet_ids' => $outletIds,
                'product_scopes' => $productScopes,
            ]
        );
        $url = route('invitations.accept', ['token' => $plain]);
        $scopeSummary = [];
        if ($outletIds !== []) {
            $names = Outlet::whereIn('id', $outletIds)->pluck('name')->implode(', ');
            if ($names !== '') {
                $scopeSummary[] = "Cabang: {$names}";
            }
        }
        if ($productScopes !== null) {
            $scopeSummary[] = 'Aplikasi: '.implode(', ', $productScopes);
        }
        $scopeLine = $scopeSummary === [] ? '' : "\n".implode(' | ', $scopeSummary)."\n";
        try {
            Mail::raw(
                "Halo,\n\nAnda diundang bergabung ke toko {$tenant->company_name} sebagai {$data['role']}.{$scopeLine}\nTerima dalam 7 hari lewat tautan berikut:\n{$url}",
                fn ($m) => $m->to($email)->subject("Undangan bergabung: {$tenant->company_name}")
            );
        } catch (\Throwable) {
        }
        app(\App\Services\Saas\CentralAuthService::class)->audit(
            Auth::id(), 'tenant.invite_sent', "Undangan ke {$email} ({$data['role']}).", $request->ip(), $tenant->getKey()
        );
        return back()->with('success', 'Undangan dikirim ke '.$email.'.');
    }

    public function revoke(TenantInvitation $invitation)
    {
        $this->need('create-sistem');
        $tenant = $this->tenant();
        abort_unless($invitation->tenant_id === $tenant->getKey(), 404);
        $invitation->delete();
        return back()->with('success', 'Undangan dibatalkan.');
    }

    private function findInvite(string $token): ?TenantInvitation
    {
        $invite = TenantInvitation::where('token_hash', hash('sha256', $token))->first();
        if (! $invite || ! $invite->isUsable()) {
            return null;
        }
        if (! $invite->tenant || $invite->tenant->status !== 'active') {
            return null;
        }
        return $invite;
    }

    public function acceptForm(string $token)
    {
        $invite = $this->findInvite($token);
        if (! $invite) {
            abort(404);
        }
        $central = Auth::guard('central')->user();
        if ($central && strtolower((string) $central->email) === strtolower($invite->email)) {
            return $this->acceptInvite($invite, $central, request(), null);
        }
        $exists = GlobalUser::where('email', $invite->email)->exists();
        return view('auth.invitation-accept', ['invite' => $invite, 'exists' => $exists]);
    }

    public function accept(Request $request, string $token, TenantDatabaseManager $db)
    {
        $invite = $this->findInvite($token);
        if (! $invite) {
            abort(404);
        }
        $central = Auth::guard('central')->user();
        if ($central && strtolower((string) $central->email) === strtolower($invite->email)) {
            return $this->acceptInvite($invite, $central, $request, null);
        }
        if (GlobalUser::where('email', $invite->email)->exists()) {
            return redirect('/login')->withErrors(['email' => 'Email ini sudah terdaftar. Masuk dulu, lalu buka tautan undangan.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);
        $global = GlobalUser::create([
            'name' => $data['name'],
            'email' => $invite->email,
            'password' => $data['password'],
            // Tautan undangan bertanda tangan = bukti kepemilikan email.
            'email_verified_at' => now(),
        ]);
        $global = $global->fresh() ?? $global;
        Auth::guard('central')->login($global);
        $request->session()->regenerate();
        return $this->acceptInvite($invite, $global->fresh(), $request, $data['name']);
    }

    private function acceptInvite(TenantInvitation $invite, GlobalUser $global, Request $request, ?string $name)
    {
        $tenant = $invite->tenant;
        // Membership pusat.
        TenantMembership::updateOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => $invite->role, 'active' => true, 'invited_by' => $invite->invited_by, 'accepted_at' => now()]
        );
        // Akun operasional tenant (relasi transaksi/audit/outlet).
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            $conn = DB::connection('tenant');
            $outletIds = array_values(array_map('intval', (array) ($invite->outlet_ids ?? [])));
            $validOutletIds = $outletIds === []
                ? []
                : $conn->table('outlets')->whereIn('id', $outletIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
            // Undangan lama tanpa pilihan outlet: non-owner otomatis mendapat semua outlet aktif.
            if ($validOutletIds === [] && strtolower((string) $invite->role) !== 'owner') {
                $validOutletIds = $conn->table('outlets')->where('active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            }
            $scopes = $invite->product_scopes;
            $scopesJson = is_array($scopes) && $scopes !== [] ? json_encode(array_values($scopes)) : null;

            $row = $conn->table('users')->where('email', $invite->email)->first();
            if (! $row) {
                $id = $conn->table('users')->insertGetId([
                    'name' => $name ?: $global->name,
                    'email' => $invite->email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => $invite->role,
                    'active' => true,
                    'product_scopes' => $scopesJson,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $roleModel = \App\Models\Role::where('slug', $invite->role)->first();
                if ($roleModel) {
                    $conn->table('role_user')->insert([
                        'role_id' => $roleModel->getKey(), 'user_id' => $id,
                    ]);
                }
            } else {
                $id = (int) $row->id;
                $conn->table('users')->where('id', $id)->update([
                    'role' => $invite->role,
                    'product_scopes' => $scopesJson,
                    'updated_at' => now(),
                ]);
            }

            foreach ($validOutletIds as $outletId) {
                $conn->table('user_outlet')->insertOrIgnore([
                    'user_id' => $id,
                    'outlet_id' => $outletId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
        app(\App\Services\Saas\CentralAuthService::class)->syncDirectory($tenant, $invite->email);
        $invite->update(['accepted_at' => now()]);
        app(\App\Services\Saas\CentralAuthService::class)->audit(
            $global->getKey(), 'tenant.invite_accepted', "Bergabung ke {$tenant->company_name}.", $request->ip(), $tenant->getKey()
        );
        return redirect('/lanjut')->with('status', "Selamat datang di {$tenant->company_name}!");
    }
}
