<?php

namespace App\Services\Saas;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SSO OIDC Authorization Code Flow generik (tanpa vendor hardcode).
 * Endpoint bisa dikonfigurasi eksplisit atau via discovery
 * `{issuer}/.well-known/openid-configuration`.
 */
class OidcService
{
    public function enabled(): bool
    {
        $cfg = (array) config('saas.oidc', []);
        if (empty($cfg['enabled']) || empty($cfg['client_id'])) {
            return false;
        }

        return ! empty($cfg['authorize_endpoint']) || ! empty($cfg['issuer']);
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('saas.oidc.redirect_uri', ''));

        return $configured !== '' ? $configured : route('auth.oidc.callback');
    }

    /** @return array<string,mixed> */
    public function discovery(): array
    {
        $cfg = (array) config('saas.oidc', []);
        if (! empty($cfg['authorize_endpoint']) && ! empty($cfg['token_endpoint'])) {
            return [
                'authorization_endpoint' => (string) $cfg['authorize_endpoint'],
                'token_endpoint' => (string) $cfg['token_endpoint'],
                'userinfo_endpoint' => (string) ($cfg['userinfo_endpoint'] ?? ''),
            ];
        }
        $issuer = rtrim((string) ($cfg['issuer'] ?? ''), '/');
        if ($issuer === '') {
            throw new RuntimeException('Issuer OIDC belum dikonfigurasi.');
        }
        $cacheKey = 'oidc.discovery:'.sha1($issuer);
        $doc = Cache::get($cacheKey);
        if (! is_array($doc)) {
            $url = $issuer.'/.well-known/openid-configuration';
            $res = Http::timeout(10)->acceptJson()->get($url);
            if (! $res->successful() || ! is_array($res->json())) {
                throw new RuntimeException('Discovery OIDC gagal (HTTP '.$res->status().').');
            }
            $doc = (array) $res->json();
            Cache::put($cacheKey, $doc, now()->addHour());
        }
        if (empty($doc['authorization_endpoint']) || empty($doc['token_endpoint'])) {
            throw new RuntimeException('Dokumen discovery OIDC tidak memuat endpoint wajib.');
        }

        return $doc;
    }

    public function authorizationUrl(string $state, string $nonce): string
    {
        $doc = $this->discovery();
        $cfg = (array) config('saas.oidc', []);
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => (string) $cfg['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'scope' => (string) ($cfg['scopes'] ?? 'openid email profile'),
            'state' => $state,
            'nonce' => $nonce,
        ]);

        return $doc['authorization_endpoint'].(str_contains((string) $doc['authorization_endpoint'], '?') ? '&' : '?').$query;
    }

    /** @return array<string,mixed> token response */
    public function exchangeCode(string $code): array
    {
        $doc = $this->discovery();
        $cfg = (array) config('saas.oidc', []);
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
            'client_id' => (string) $cfg['client_id'],
        ];
        if (! empty($cfg['client_secret'])) {
            $params['client_secret'] = (string) $cfg['client_secret'];
        }
        $res = Http::timeout(15)->acceptJson()->asForm()->post((string) $doc['token_endpoint'], $params);
        if (! $res->successful() || ! is_array($res->json())) {
            throw new RuntimeException('Penukaran kode OIDC gagal (HTTP '.$res->status().').');
        }
        $tokens = (array) $res->json();
        if (empty($tokens['access_token']) && empty($tokens['id_token'])) {
            throw new RuntimeException('Respons token OIDC tidak memuat access_token/id_token.');
        }

        return $tokens;
    }

    /** @return array{email:string,name:string,sub:string} */
    public function userInfo(array $tokens): array
    {
        $doc = $this->discovery();
        $claims = [];
        $userinfo = (string) ($doc['userinfo_endpoint'] ?? '');
        if ($userinfo !== '' && ! empty($tokens['access_token'])) {
            $res = Http::timeout(10)->acceptJson()->withToken((string) $tokens['access_token'])->get($userinfo);
            if (! $res->successful() || ! is_array($res->json())) {
                throw new RuntimeException('Pengambilan userinfo OIDC gagal (HTTP '.$res->status().').');
            }
            $claims = (array) $res->json();
        } elseif (! empty($tokens['id_token'])) {
            $parts = explode('.', (string) $tokens['id_token']);
            if (count($parts) < 2) {
                throw new RuntimeException('id_token OIDC tidak valid.');
            }
            $json = base64_decode(strtr($parts[1], '-_', '+/').str_repeat('=', (4 - strlen($parts[1]) % 4) % 4), true);
            $claims = is_string($json) ? (array) json_decode($json, true) : [];
        }
        $email = strtolower(trim((string) ($claims['email'] ?? $claims['preferred_username'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Klaim email dari penyedia SSO tidak valid.');
        }

        return [
            'email' => $email,
            'name' => trim((string) ($claims['name'] ?? $claims['given_name'] ?? explode('@', $email)[0])),
            'sub' => (string) ($claims['sub'] ?? ''),
        ];
    }

    /** @return \App\Models\Saas\GlobalUser|null */
    public function resolveUser(array $profile)
    {
        $user = \App\Models\Saas\GlobalUser::where('email', $profile['email'])->first();
        if ($user) {
            return $user;
        }
        if (! config('saas.oidc.auto_provision', false)) {
            return null;
        }
        return \App\Models\Saas\GlobalUser::create([
            'name' => $profile['name'] ?: $profile['email'],
            'email' => $profile['email'],
            'password' => bcrypt(bin2hex(random_bytes(24))),
            'email_verified_at' => now(),
            'active' => true,
        ]);
    }
}
