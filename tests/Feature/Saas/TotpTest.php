<?php

namespace Tests\Feature\Saas;

class TotpTest extends SaasTestCase
{
    public function test_rfc6238_vector(): void
    {
        // Secret ASCII "12345678901234567890", T=59 → 287082 (6 digit).
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', \App\Support\Totp::codeAt($secret, 59));
        $this->assertTrue(\App\Support\Totp::verify($secret, '287082', 59));
        $this->assertFalse(\App\Support\Totp::verify($secret, '123456', 59));
        // Jendela ±1 langkah.
        $this->assertTrue(\App\Support\Totp::verify($secret, \App\Support\Totp::codeAt($secret, 59 + 30), 59));
        $this->assertFalse(\App\Support\Totp::verify($secret, \App\Support\Totp::codeAt($secret, 59 + 90), 59));
    }

    public function test_secret_roundtrip(): void
    {
        $secret = \App\Support\Totp::generateSecret();
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
        $this->assertTrue(\App\Support\Totp::verify($secret, \App\Support\Totp::codeAt($secret, time())));
    }
}
