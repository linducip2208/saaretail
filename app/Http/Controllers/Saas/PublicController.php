<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

class PublicController extends Controller
{
    public function registerForm()
    {
        return view('saas.register', ['plans' => Plan::where('active', true)->orderBy('price_monthly')->get()]);
    }

    public function register(Request $request, TenantProvisioner $provisioner)
    {
        $request->merge(['slug' => strtolower(trim((string) $request->input('slug', '')))]);
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'slug' => [
                'required', 'string', 'max:32', 'unique:tenants,slug',
                'regex:/^[a-z0-9][a-z0-9_]{2,31}$/',
            ],
            'owner_name' => 'required|string|max:150',
            'owner_email' => 'required|email|max:190',
            'password' => 'required|string|min:8|max:100',
            'plan_slug' => 'required|exists:plans,slug',
        ], [
            'slug.regex' => 'Slug hanya huruf kecil/angka/underscore, 3-32 karakter, diawali huruf/angka.',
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
                $data['company_name'], $data['slug'], $data['owner_email'], $data['plan_slug']
            );
            $tenant->update(['owner_saas_user_id' => $user->getKey(), 'owner_name' => $data['owner_name']]);
            return $tenant;
        });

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

        return view('saas.registered', ['tenant' => $tenant]);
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
