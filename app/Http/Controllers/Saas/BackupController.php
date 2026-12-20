<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

/**
 * Manajemen backup/restore tenant dari Admin Platform.
 * Restore membutuhkan konfirmasi slug tenant (aksi berisiko tinggi).
 */
class BackupController extends Controller
{
    public function index()
    {
        $tenants = Tenant::orderBy('company_name')->get()->map(function (Tenant $t) {
            $dir = storage_path('app/backups/'.$t->slug);
            $files = glob($dir.'/*') ?: [];
            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
            $t->setAttribute('backup_files', $files);
            $t->setAttribute('backup_latest', $files[0] ?? null);
            $t->setAttribute('backup_count', count($files));

            return $t;
        });

        return view('saas.backups', ['tenants' => $tenants]);
    }

    public function run(Tenant $tenant)
    {
        $code = Artisan::call('saas:backup-tenant', ['tenant' => $tenant->slug, '--encrypt' => true]);
        $out = trim(Artisan::output());
        if ($code !== 0) {
            return back()->withErrors(['backup' => 'Backup gagal: '.$out]);
        }
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'backup.run',
            'detail' => 'Backup manual terenkripsi untuk '.$tenant->slug.'.',
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Backup '.$tenant->slug.' selesai.');
    }

    public function restore(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'confirm_slug' => 'required|string',
        ]);
        if ($data['confirm_slug'] !== $tenant->slug) {
            return back()->withErrors(['confirm_slug' => 'Konfirmasi ID Toko tidak cocok.']);
        }
        $code = Artisan::call('saas:restore-tenant', ['tenant' => $tenant->slug, '--force' => true]);
        $out = trim(Artisan::output());
        if ($code !== 0) {
            return back()->withErrors(['restore' => 'Restore gagal: '.$out]);
        }
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'backup.restore',
            'detail' => 'Restore backup untuk '.$tenant->slug.'.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Restore '.$tenant->slug.' selesai. Verifikasi dengan saas:health.');
    }
}
