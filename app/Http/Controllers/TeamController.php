<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Saas\TenantMemberScopeService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola pengguna & hak akses role dari UI Tillora (/app).
 * Satu-satunya sumber kebenaran tetap pivot role_user + role_permission;
 * kolom `users.role` disinkronkan otomatis oleh hook model.
 */
class TeamController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403);
    }

    /**
     * Sinkron identitas pusat + keanggotaan dari user operasional.
     * Hanya berjalan dalam konteks tenant (instalasi tunggal dilewati).
     */
    private function syncIdentity(\App\Models\User $user, ?string $plainPassword = null): void
    {
        $tenant = TenantContext::get();
        if (! $tenant) {
            return;
        }
        try {
            $attrs = ['name' => $user->name, 'active' => (bool) $user->active];
            if ($plainPassword !== null && $plainPassword !== '') {
                $attrs['password'] = $plainPassword;
            }
            $global = \App\Models\Saas\GlobalUser::firstOrCreate(
                ['email' => strtolower((string) $user->email)], $attrs
            );
            \App\Models\Saas\TenantMembership::updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
                ['role' => $user->role ?: 'kasir', 'active' => (bool) $user->active, 'accepted_at' => now()]
            );
            app(\App\Services\Saas\CentralAuthService::class)->syncDirectory($tenant, (string) $user->email);
        } catch (\Throwable) {
        }
    }

    /** @return \Illuminate\Support\Collection<int,\App\Models\Saas\Product> */
    private function tenantProducts()
    {
        $tenant = TenantContext::get();

        return $tenant ? app(TenantMemberScopeService::class)->productsForTenant($tenant, true) : collect();
    }

    /** @return string[] */
    private function allowedProductSlugs(): array
    {
        $tenant = TenantContext::get();

        return $tenant ? app(TenantMemberScopeService::class)->allowedProductSlugs($tenant) : [];
    }

    /** @return array<int,mixed> */
    private function productScopeRules(array $allowedSlugs): array
    {
        return [
            'product_scopes' => ['nullable', 'array'],
            'product_scopes.*' => $allowedSlugs === []
                ? ['prohibited']
                : ['string', Rule::in($allowedSlugs)],
        ];
    }

    public function users(Request $request)
    {
        $this->need('view-sistem');

        $users = User::with('roles')
            ->when($request->q, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('app.pages.users-manage', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(),
            'products' => $this->tenantProducts(),
        ]);
    }

    public function userStore(Request $request)
    {
        $this->need('create-sistem');

        $allowedSlugs = $this->allowedProductSlugs();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:100',
            'role' => 'required|exists:roles,slug',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'exists:outlets,id',
        ] + $this->productScopeRules($allowedSlugs));

        $role = Role::where('slug', $data['role'])->firstOrFail();

        // Batas paket SaaS (hanya saat request bertenant; instalasi tunggal bebas).
        $tenant = TenantContext::get();
        if ($tenant) {
            $ent = app(\App\Services\Saas\EntitlementService::class);
            if (! $ent->canAddUser($tenant, User::count())) {
                return back()->withErrors(['user' => 'Batas pengguna paket Anda tercapai. Upgrade paket untuk menambah pengguna.'])->withInput();
            }
        }

        $productScopes = app(TenantMemberScopeService::class)->normalizeProductScopes(
            $data['product_scopes'] ?? [],
            $tenant,
            $role->slug
        );

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role->slug,
            'active' => true,
            'product_scopes' => $productScopes,
        ]);
        $user->roles()->sync([$role->id]);
        $user->outlets()->sync($data['outlet_ids'] ?? []);
        $this->syncIdentity($user->fresh(), $data['password']);

        return back()->with('success', 'Pengguna "'.$user->name.'" dibuat.');
    }

    public function userEdit(User $user)
    {
        $this->need('edit-sistem');

        return view('app.pages.user-form', [
            'user' => $user->load('roles', 'outlets'),
            'roles' => Role::orderBy('name')->get(),
            'outlets' => Outlet::where('active', true)->orderBy('name')->get(),
            'products' => $this->tenantProducts(),
        ]);
    }

    public function userUpdate(Request $request, User $user)
    {
        $this->need('edit-sistem');

        $allowedSlugs = $this->allowedProductSlugs();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8|max:100',
            'role' => 'required|exists:roles,slug',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'exists:outlets,id',
        ] + $this->productScopeRules($allowedSlugs));

        $role = Role::where('slug', $data['role'])->firstOrFail();
        $tenant = TenantContext::get();
        $existingScopes = $user->accessibleProductSlugs();
        if ($role->slug === 'owner') {
            $scopes = null;
        } elseif ($request->has('product_scopes_present') || $request->exists('product_scopes')) {
            $scopes = app(TenantMemberScopeService::class)->normalizeProductScopes(
                $data['product_scopes'] ?? [],
                $tenant,
                $role->slug
            );
        } else {
            $scopes = $existingScopes === [] ? null : $existingScopes;
        }

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $role->slug,
            'product_scopes' => $scopes,
        ] + (! empty($data['password']) ? ['password' => $data['password']] : []));
        $user->roles()->sync([$role->id]);
        $user->outlets()->sync($data['outlet_ids'] ?? []);
        $this->syncIdentity($user->fresh());

        return redirect()->route('team.users')->with('success', 'Pengguna "'.$user->name.'" disimpan.');
    }

    public function userToggleActive(User $user)
    {
        $this->need('edit-sistem');

        abort_if((int) $user->id === (int) auth()->id(), 422, 'Tidak bisa menonaktifkan akun sendiri.');
        if ($user->active && $user->isSuperAdmin() && User::where('active', true)->where('id', '!=', $user->id)->where(function ($q) {
            $q->where('role', 'owner')->orWhereHas('roles.permissions', fn ($p) => $p->where('slug', '*'));
        })->doesntExist()) {
            abort(422, 'Tidak bisa menonaktifkan owner aktif terakhir.');
        }

        $user->update(['active' => ! $user->active]);
        $this->syncIdentity($user->fresh());

        return back()->with('success', 'Status "'.$user->name.'" diubah.');
    }

    public function userDestroy(User $user)
    {
        $this->need('delete-sistem');

        abort_if((int) $user->id === (int) auth()->id(), 422, 'Tidak bisa menghapus akun sendiri.');
        $name = $user->name;
        $email = $user->email;
        if (! $user->delete()) {
            return back()->withErrors(['user' => 'Pengguna ini tidak boleh dihapus (owner aktif terakhir).']);
        }
        try {
            if ($tenant = TenantContext::get()) {
                \App\Models\Saas\TenantMembership::where('tenant_id', $tenant->getKey())
                    ->whereHas('user', fn ($q) => $q->where('email', $email))->delete();
            }
        } catch (\Throwable) {
        }

        return redirect()->route('team.users')->with('success', 'Pengguna "'.$name.'" dihapus.');
    }

    public function security(Request $request)
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $histories = collect();
        try {
            if (\Illuminate\Support\Facades\Schema::connection('central')->hasTable('login_histories')) {
                $histories = \App\Models\Saas\LoginHistory::where('email', strtolower((string) $user->email))
                    ->orderByDesc('id')->limit(50)->get();
            }
        } catch (\Throwable) {
            $histories = collect();
        }

        return view('app.pages.team-security', [
            'histories' => $histories,
            'user' => $user,
        ]);
    }

    public function rolePermissions(Request $request)
    {
        $this->need('edit-sistem');

        $roles = Role::with('permissions')->orderBy('name')->get();
        $grouped = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
        $groupLabels = Permission::groups();
        $selected = Role::where('slug', $request->input('role', 'manager'))->first() ?? $roles->first();

        return view('app.pages.role-permissions', compact('roles', 'grouped', 'groupLabels', 'selected'));
    }

    public function rolePermissionsUpdate(Request $request, Role $role)
    {
        $this->need('edit-sistem');

        abort_if($role->is_system && ! in_array($role->slug, ['owner', 'manager', 'admin', 'kasir', 'gudang'], true), 422);

        $data = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        // Owner selalu punya semua (hak '*' tak boleh dicabut lewat sini).
        if ($role->slug === 'owner' && ! in_array(
            Permission::where('slug', '*')->value('id'),
            array_map('intval', (array) ($data['permissions'] ?? []))
        )) {
            return back()->withErrors(['permissions' => 'Hak Super Admin milik owner tidak boleh dicabut.']);
        }

        $role->permissions()->sync(array_map('intval', (array) ($data['permissions'] ?? [])));

        return back()->with('success', 'Hak akses role "'.$role->name.'" disimpan.');
    }
}
