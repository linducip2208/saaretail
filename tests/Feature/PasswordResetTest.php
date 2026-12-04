<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_bisa_minta_tautan_dan_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, \App\Notifications\ResetPasswordNotification::class);

        $token = Password::broker()->createToken($user);

        $this->get("/reset-password/{$token}?email=" . urlencode($user->email))->assertOk();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'barupassword123',
            'password_confirmation' => 'barupassword123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('barupassword123', $user->fresh()->password));

        $this->post('/login', ['email' => $user->email, 'password' => 'barupassword123'])
            ->assertRedirect('/app');
    }

    public function test_email_tak_terdaftar_tetap_respons_generik(): void
    {
        // Anti user-enumeration: email asing mendapat respons identik
        // (redirect + status generik), tanpa session errors.
        $this->post('/forgot-password', ['email' => 'asing@example.com'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }

    public function test_token_salah_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $this->post('/reset-password', [
            'token' => 'token-salah',
            'email' => $user->email,
            'password' => 'barupassword123',
            'password_confirmation' => 'barupassword123',
        ])->assertSessionHasErrors('email');
    }

    public function test_password_minimal_8_karakter(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');
    }
}
