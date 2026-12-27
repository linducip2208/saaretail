<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasPushToken;
use App\Services\Saas\NotificationService;
use App\Services\Saas\PushTokenService;
use App\Services\Saas\WebPushService;
use Illuminate\Support\Facades\Http;

class WebPushTest extends SaasTestCase
{
    private function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function test_vapid_headers_and_encrypted_web_push_delivery(): void
    {
        $keys = WebPushService::generateKeyPair();
        config([
            'saas.web_push.private_key' => $keys['private_key'],
            'saas.web_push.public_key' => $keys['public_key'],
            'saas.web_push.subject' => 'mailto:test@contoh.id',
        ]);
        $webPush = app(WebPushService::class);
        $this->assertTrue($webPush->enabled());
        $publicKey = $webPush->publicKey();
        $this->assertSame($keys['public_key'], $publicKey);
        $this->assertSame(87, strlen($publicKey)); // 65 byte uncompressed P-256 -> base64url

        // Subscription browser: kunci UA P-256 + auth secret 16 byte.
        $cnfCandidates = [
            (string) (getenv('OPENSSL_CONF') ?: ''),
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            '/etc/ssl/openssl.cnf',
            '/usr/lib/ssl/openssl.cnf',
        ];
        $opensslOpts = [];
        foreach ($cnfCandidates as $cnf) {
            if ($cnf !== '' && is_file($cnf)) {
                $opensslOpts = ['config' => $cnf];
                break;
            }
        }
        $uaKey = openssl_pkey_new($opensslOpts + ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $det = openssl_pkey_get_details($uaKey);
        $uaPublic = "\x04".str_pad($det['ec']['x'], 32, "\x00", STR_PAD_LEFT).str_pad($det['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $p256dh = $this->b64url($uaPublic);
        $auth = $this->b64url(random_bytes(16));
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

        $tenant = $this->makeTenant('toko_push');
        $service = app(PushTokenService::class);
        $record = $service->register($tenant, 'pos-laundry', 'siti.push@contoh.id', $endpoint, 'web', $p256dh, $auth);
        $this->assertSame($p256dh, $record->p256dh);
        $this->assertSame($auth, $record->auth);
        $this->assertSame([$endpoint], $service->tokensFor($tenant, 'pos-laundry', 'siti.push@contoh.id', null));

        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);
        $results = app(NotificationService::class)->dispatch('vertical.laundry.status_changed', [
            'tenant' => $tenant,
            'channels' => ['push'],
            'title' => 'Update laundry',
            'body' => 'Pesanan siap diambil',
            'payload' => ['device_tokens' => [$endpoint], 'url' => 'https://pos-retail.test/tracking/x'],
        ]);
        $this->assertNotEmpty($results);
        $this->assertSame('sent', $results[0]->status);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'channel' => 'push', 'status' => 'sent',
        ], 'central');
        $this->assertSame(1, SaasPushToken::where('tenant_id', $tenant->getKey())->whereNotNull('p256dh')->count());

        Http::assertSent(function ($request) use ($endpoint, $publicKey) {
            if ($request->url() !== $endpoint) {
                return false;
            }
            $hdr = function (string $name) use ($request): string {
                $v = $request->header($name);

                return is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
            };
            $authz = $hdr('Authorization');
            $body = $request->body();
            $isEncrypted = strlen($body) > 86
                && unpack('N', substr($body, 16, 4))[1] === 4096
                && ord($body[20]) === 65
                && substr($body, 21, 65) !== '';

            return str_starts_with($authz, 'vapid t=')
                && str_contains($authz, ', k='.$publicKey)
                && $hdr('Content-Encoding') === 'aes128gcm'
                && $hdr('TTL') === '3600'
                && $isEncrypted;
        });
    }

    public function test_web_push_command_generates_vapid_keys(): void
    {
        $this->artisan('push:vapid-keys')
            ->expectsOutputToContain('SAAS_VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('SAAS_VAPID_PRIVATE_KEY=')
            ->assertSuccessful();
    }
}
