<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsoSetupTest extends TestCase
{
    public function test_the_connection_can_be_checked_before_saving(): void
    {
        $admin = $this->user('boss@example.com');
        $admin->forceFill(['is_super_admin' => true])->save();
        Http::fake([
            'good.example/*' => Http::response(['authorization_endpoint' => 'https://good.example/a', 'token_endpoint' => 'https://good.example/t', 'userinfo_endpoint' => 'https://good.example/u']),
            '*' => Http::response('nope', 404),
        ]);
        $this->actingAs($admin)->get('/admin/settings/services')->assertOk()->assertSee('Microsoft Entra ID')->assertSee(url('auth/sso/callback'));
        $this->postJson('/admin/sso/test', ['issuer' => 'https://good.example'])->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/admin/sso/test', ['issuer' => 'https://bad.example'])->assertOk()->assertJson(['ok' => false]);
        $this->post('/admin/config/services', ['OIDC_ISSUER' => 'https://login.microsoftonline.com/common/v2.0', 'OIDC_TRUST_EMAIL' => '1', 'current_password' => 'secret-password-1'])
            ->assertSessionHasErrors('OIDC_TRUST_EMAIL');
        $this->guest()->actingAs($this->user('a@example.com'))->postJson('/admin/sso/test', ['issuer' => 'https://good.example'])->assertForbidden();
    }

    public function test_vouched_addresses_never_open_an_administrator_account(): void
    {
        config(['platform.sso.issuer' => 'https://idp.example', 'platform.sso.client_id' => 'x', 'platform.sso.trust_email' => true]);
        $admin = $this->user('boss@example.com');
        $admin->forceFill(['is_super_admin' => true])->save();
        $email = 'boss@example.com';
        Http::fake(function ($request) use (&$email) {
            return match (true) {
                str_contains($request->url(), 'openid-configuration') => Http::response(['token_endpoint' => 'https://idp.example/t', 'userinfo_endpoint' => 'https://idp.example/u']),
                str_contains($request->url(), '/t') => Http::response(['access_token' => 'a']),
                default => Http::response(['sub' => $email, 'preferred_username' => $email]),
            };
        });
        $this->guest()->withSession(['oidc_state' => 's'])->get('/auth/sso/callback?state=s&code=c')->assertRedirect('/login');
        $this->assertGuest();

        $email = 'anna@example.com';
        $this->withSession(['oidc_state' => 's'])->get('/auth/sso/callback?state=s&code=c')->assertRedirect();
        $this->assertAuthenticated();
    }
}
