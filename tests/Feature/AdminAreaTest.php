<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminAreaTest extends TestCase
{
    public function test_administration_has_its_own_sidebar(): void
    {
        $this->withHeader('Accept-Language', 'de-CH');
        $this->post('/register', ['type' => 'company', 'company_name' => 'Muster AG', 'company_slug' => 'muster', 'name' => 'Berta Boss',
            'email' => 'berta@muster.ch', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1', 'consent' => '1']);
        $boss = User::where('email', 'berta@muster.ch')->firstOrFail();
        $boss->forceFill(['email_verified_at' => now()])->save();

        foreach (['/company', '/company/team', '/company/statistics', '/company/billing', '/company/access', '/company/setup'] as $path) {
            $this->actingAs($boss)->get($path)->assertOk()->assertSee('Firmenverwaltung')->assertSee('Zurück zur Plattform')->assertDontSee('href="/themes"', false);
        }
        $this->actingAs($boss)->get('/dashboard')->assertSee('href="/themes"', false)->assertDontSee('Zurück zur Plattform');

        $boss->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($boss)->get('/admin/updates')->assertOk()->assertSee('Plattform-Verwaltung')->assertDontSee('href="/themes"', false);
    }
}
