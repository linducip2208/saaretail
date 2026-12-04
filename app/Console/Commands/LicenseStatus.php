<?php

namespace App\Console\Commands;

use App\Services\LicenseClient;
use Illuminate\Console\Command;

class LicenseStatus extends Command
{
    protected $signature = 'license:status
        {--domain= : Domain yang dicek (default: host dari APP_URL)}
        {--json : Keluarkan hasil sebagai JSON}';

    protected $description = 'Cek status lisensi: domain terikat, masa aktif, heartbeat, dan sisa grace';

    public function handle(LicenseClient $client): int
    {
        $domain = $this->resolveDomain();
        if ($domain === '') {
            $this->error('Domain tidak diketahui. Isi APP_URL di .env atau pakai --domain=contoh.com');

            return self::FAILURE;
        }

        $lockPath   = (string) config('license.lock_file');
        $lockExists = file_exists($lockPath);
        $payload    = $client->payload($domain);
        $data       = is_array($payload['data'] ?? null) ? $payload['data'] : null;
        $hb         = $client->heartbeatState();
        $now        = time();

        $status = 'unpaired';
        $notes  = [];

        if (! $lockExists) {
            $notes[] = 'File lisensi belum ada. Buka /__pair di browser untuk aktivasi.';
        } elseif (! $data) {
            $notes[] = 'File lisensi ada tetapi tidak bisa dibaca. Penyebab umum: APP_KEY di-generate ulang setelah pairing, atau file lock dipindah dari domain lain.';
        } elseif (($data['domain'] ?? null) !== $domain) {
            $status  = 'domain_mismatch';
            $notes[] = 'Lisensi terikat ke domain '.($data['domain'] ?? '?').'. Lakukan pairing ulang untuk domain ini.';
        } elseif (! empty($data['expires_at']) && strtotime((string) $data['expires_at']) < $now) {
            $status  = 'expired';
            $notes[] = 'Masa aktif lisensi sudah lewat ('.$data['expires_at'].').';
        } else {
            $status = 'active';
        }

        $offlineSince   = ! empty($hb['offline_since']) ? (int) $hb['offline_since'] : null;
        $graceRemaining = $offlineSince !== null
            ? max(0, (int) $hb['grace'] - ($now - $offlineSince))
            : null;

        if ($graceRemaining === 0 && $status === 'active') {
            $status  = 'grace_expired';
            $notes[] = 'Server lisensi tidak terjangkau melebihi masa grace. Hubungkan internet agar heartbeat bisa jalan.';
        }

        $result = [
            'app_version'     => $this->appVersion(),
            'status'          => $status,
            'domain'          => $domain,
            'lock_file'       => $lockPath,
            'installed_at'    => $data['issued_at'] ?? null,
            'installation_id' => $data['installation_id'] ?? null,
            'plan'            => $data['plan'] ?? null,
            'expires_at'      => $data['expires_at'] ?? null,
            'days_left'       => $this->daysLeft($data['expires_at'] ?? null),
            'last_heartbeat'  => $hb['last'] ? date('Y-m-d H:i:s', (int) $hb['last']) : null,
            'grace_remaining' => $graceRemaining,
            'notes'           => $notes,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $status === 'active' ? self::SUCCESS : self::FAILURE;
        }

        $this->line('POS Retail v'.$result['app_version']);
        $this->newLine();
        $this->table(['Item', 'Nilai'], [
            ['Status', $this->statusLabel($status)],
            ['Domain', $domain],
            ['Domain terikat', $data['domain'] ?? '—'],
            ['Installation ID', $result['installation_id'] ?? '—'],
            ['Paket', $result['plan'] ?? '—'],
            ['Dipasang', $result['installed_at'] ?? '—'],
            ['Berakhir', $result['expires_at'] ?? 'tanpa batas'],
            ['Sisa hari', $result['days_left'] ?? '—'],
            ['Heartbeat terakhir', $result['last_heartbeat'] ?? 'belum pernah'],
            ['Sisa grace', $graceRemaining !== null ? $this->humanSeconds($graceRemaining) : '—'],
            ['File lock', $lockExists ? $lockPath : 'belum ada'],
        ]);

        foreach ($notes as $note) {
            $this->warn('• '.$note);
        }

        return $status === 'active' ? self::SUCCESS : self::FAILURE;
    }

    private function resolveDomain(): string
    {
        $domain = (string) $this->option('domain');

        if ($domain === '') {
            $domain = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        }

        return strtolower(trim($domain));
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'active'          => 'AKTIF',
            'expired'         => 'KEDALUWARSA',
            'domain_mismatch' => 'DOMAIN TIDAK COCOK',
            'grace_expired'   => 'GRACE HABIS',
            default           => 'BELUM TERPASANG',
        };
    }

    private function daysLeft(?string $expiresAt): ?string
    {
        if (! $expiresAt) {
            return null;
        }

        $diff = strtotime($expiresAt) - time();

        return $diff > 0 ? (string) (int) ceil($diff / 86400) : '0';
    }

    private function humanSeconds(int $seconds): string
    {
        if ($seconds <= 0) {
            return 'habis';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);

        return $days > 0 ? "{$days} hari {$hours} jam" : "{$hours} jam";
    }

    private function appVersion(): string
    {
        $path = base_path('VERSION');

        if (! is_file($path)) {
            return 'dev';
        }

        return trim((string) file_get_contents($path)) ?: 'dev';
    }
}
