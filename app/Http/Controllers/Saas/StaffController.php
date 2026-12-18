<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Manajemen staf Admin Platform + role/permission (least privilege).
 */
class StaffController extends Controller
{
    public function index()
    {
        return view('saas.staff', [
            'users' => SaasUser::with('role')->orderBy('name')->paginate(30),
            'roles' => SaasRole::with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190|unique:central.saas_users,email',
            'password' => 'required|string|min:8|max:100',
            'role_slug' => 'required|exists:central.saas_roles,slug',
            'active' => 'nullable|boolean',
        ]);
        $role = SaasRole::where('slug', $data['role_slug'])->firstOrFail();
        $user = SaasUser::create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'saas_role_id' => $role->getKey(),
            'active' => $request->boolean('active', true),
            'email_verified_at' => now(),
        ]);
        $this->audit('staff.created', 'Staf '.$user->email.' dibuat dengan role '.$role->slug.'.');

        return back()->with('success', 'Staf '.$user->email.' ditambahkan.');
    }

    public function update(Request $request, SaasUser $staff)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'role_slug' => 'required|exists:central.saas_roles,slug',
            'active' => 'nullable|boolean',
            'password' => 'nullable|string|min:8|max:100',
        ]);
        if ($staff->getKey() === Auth::guard('saas')->id() && ! $request->boolean('active', true)) {
            return back()->withErrors(['active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        $role = SaasRole::where('slug', $data['role_slug'])->firstOrFail();
        $attrs = [
            'name' => $data['name'],
            'saas_role_id' => $role->getKey(),
            'active' => $request->boolean('active'),
        ];
        if (! empty($data['password'])) {
            $attrs['password'] = Hash::make($data['password']);
        }
        $staff->update($attrs);
        $this->audit('staff.updated', 'Staf '.$staff->email.' diperbarui (role '.$role->slug.', active '.($attrs['active'] ? '1' : '0').').');

        return back()->with('success', 'Staf diperbarui.');
    }

    public function updateRolePermissions(Request $request, SaasRole $role)
    {
        if ($role->slug === 'superadmin') {
            return back()->withErrors(['role' => 'Permission superadmin bersifat tetap (*).']);
        }
        $data = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|max:80',
        ]);
        $perms = collect($data['permissions'] ?? [])
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map(fn ($v) => trim($v))->filter()->unique()->values()->all();
        $role->permissions()->delete();
        foreach ($perms as $perm) {
            $role->permissions()->create(['permission' => $perm]);
        }
        $this->audit('staff.role_permissions', 'Permission role '.$role->slug.' diperbarui.');

        return back()->with('success', 'Permission role '.$role->name.' disimpan.');
    }

    private function audit(string $action, string $detail): void
    {
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
