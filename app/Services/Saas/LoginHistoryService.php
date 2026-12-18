<?php

namespace App\Services\Saas;

use App\Models\Saas\LoginHistory;
use Illuminate\Http\Request;

/**
 * Riwayat login & deteksi perangkat sederhana untuk identitas pusat
 * dan panel admin SaaS. Disimpan di central `login_histories`.
 */
class LoginHistoryService
{
    public function record(
        string $userType,
        ?int $userId,
        ?string $email,
        string $event,
        bool $success = true,
        ?string $tenantId = null,
        ?Request $request = null
    ): void {
        $request ??= request();
        $ua = $request ? substr((string) $request->userAgent(), 0, 1000) : null;
        try {
            LoginHistory::create([
                'user_type' => $userType,
                'user_id' => $userId,
                'tenant_id' => $tenantId,
                'email' => $email ? strtolower(trim($email)) : null,
                'ip' => $request?->ip(),
                'user_agent' => $ua,
                'device' => $this->deviceLabel($ua),
                'event' => $event,
                'success' => $success,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Tabel central belum ada pada instalasi legacy: jangan ganggu login.
        }
    }

    public function deviceLabel(?string $ua): string
    {
        $ua = (string) $ua;
        $device = preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 'Mobile' : 'Desktop';
        $browser = 'Lainnya';
        foreach (['Edg' => 'Edge', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                $browser = $name;
                break;
            }
        }
        $os = 'Unknown';
        foreach (['Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                $os = $name;
                break;
            }
        }

        return "{$device} · {$browser} · {$os}";
    }
}
