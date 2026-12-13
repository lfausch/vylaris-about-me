<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Totp;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_registration_creates_a_personal_workspace(): void
    {
        $this->post('/register', ['name' => 'Neu', 'email' => 'neu@example.com', 'password' => 'lang-genug-123', 'password_confirmation' => 'lang-genug-123', 'consent' => '1'])
            ->assertRedirect('/dashboard');
        $this->assertTrue($this->org(User::where('email', 'neu@example.com')->first())->is_personal);
    }

    public function test_second_factor_cannot_be_skipped_and_codes_work_once(): void
    {
        $user = $this->user();
        $secret = app(Totp::class)->secret();
        $user->forceFill(['totp_secret' => $secret])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password-1'])->assertRedirect('/two-factor');
        $this->assertGuest();
        $this->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post('/two-factor', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertFalse(app(Totp::class)->verify($user->fresh(), $code));
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_plan_limits_apply(): void
    {
        $user = $this->user();
        foreach (['aaa', 'bbb', 'ccc'] as $slug) {
            $this->profile($user, $slug);
        }
        $this->actingAs($user)->post('/profiles', ['title' => 'D', 'slug' => 'ddd', 'kind' => 'personal'])->assertSessionHasErrors('limit');
        $this->actingAs($user)->post('/profiles', ['title' => 'D', 'slug' => 'admin', 'kind' => 'personal'])->assertSessionHasErrors('slug');
    }
}
