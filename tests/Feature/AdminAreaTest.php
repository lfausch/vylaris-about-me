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

        // The company sidebar replaces the private one and the start page leads there.
        foreach (['/company', '/company/team', '/company/statistics', '/company/billing', '/company/access', '/company/setup'] as $path) {
            $this->actingAs($boss)->followingRedirects()->get($path)->assertOk()->assertSee('Firmenverwaltung')->assertDontSee('Zurück zur Plattform');
        }
        $this->actingAs($boss)->get('/dashboard')->assertRedirect('/company');

        $boss->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($boss)->get('/admin/updates')->assertOk()->assertSee('Plattform-Verwaltung')->assertSee('Zurück zur Plattform')->assertDontSee('href="/design"', false);
    }

    public function test_a_private_person_only_sees_what_applies(): void
    {
        $this->withHeader('Accept-Language', 'de-CH');
        $user = $this->user('pia@example.com');

        $page = $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Erstelle deine Seite');
        foreach (['profiles', 'themes', 'company', 'analytics', 'inbox', 'organization', 'integrations', 'automations', 'developers', 'admin'] as $hidden) {
            $page->assertDontSee('href="/'.$hidden.'"', false);
        }

        $this->profile($user, 'pia', [['type' => 'contact', 'config' => ['title' => 'Kontakt', 'form' => true]]]);
        $this->actingAs($user)->get('/dashboard')->assertSee('href="/profiles"', false)->assertSee('href="/analytics"', false)->assertSee('href="/inbox"', false)->assertDontSee('Erstelle deine Seite');
        $this->actingAs($user)->get('/company/new')->assertOk()->assertSee('Anlegen und einrichten');
    }

    public function test_the_operator_gets_a_to_do_list_and_settings_by_topic(): void
    {
        $this->withHeader('Accept-Language', 'de-CH');
        $admin = $this->user('chef@example.com');
        $admin->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Zu erledigen')->assertSee('Die Rechtstexte sind noch nicht hinterlegt.');
        foreach (['', '/legal', '/access', '/mail'] as $tab) {
            $this->actingAs($admin)->get("/admin/settings$tab")->assertOk();
        }
        $this->actingAs($admin)->post('/admin/testmail')->assertSessionHasNoErrors();
    }

    public function test_values_from_the_env_file_can_be_managed_by_the_operator(): void
    {
        $this->withHeader('Accept-Language', 'de-CH');
        $admin = $this->user('chef@example.com');
        $admin->forceFill(['is_super_admin' => true])->save();
        config(['mail.mailers.smtp.host' => 'from-env.example']);
        $save = fn (array $data, string $tab = 'mail', string $password = 'secret-password-1') => $this->actingAs($admin)->post("/admin/config/$tab", $data + ['current_password' => $password]);

        $save(['MAIL_HOST' => 'smtp.example.ch'], password: 'wrong')->assertSessionHasErrors('current_password');
        $this->actingAs($this->user('other@example.com'))->post('/admin/config/mail', ['MAIL_HOST' => 'evil.example'])->assertForbidden();

        $save(['MAIL_HOST' => 'smtp.example.ch', 'MAIL_PORT' => '587', 'MAIL_PASSWORD' => 'geheim-123', 'UPDATE_PUBLIC_KEY' => 'nope'])->assertSessionHasNoErrors();
        $this->assertSame('smtp.example.ch', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('geheim-123', config('mail.mailers.smtp.password'));
        $stored = \App\Models\Setting::where('key', 'env.MAIL_PASSWORD')->value('value');
        $this->assertNotSame('geheim-123', $stored);
        $this->assertNull(\App\Models\Setting::where('key', 'env.UPDATE_PUBLIC_KEY')->value('value'));
        $this->actingAs($admin)->get('/admin/settings/mail')->assertOk()->assertSee('smtp.example.ch')->assertDontSee('geheim-123');

        // The whole form as the browser sends it, with every value it was filled with.
        foreach (['mail', 'services', 'server'] as $tab) {
            $form = [];
            foreach (app(\App\Services\ServerConfig::class)->form($tab) as $fields) {
                foreach ($fields as $key => $field) {
                    $form[$key] = (string) $field['value'];
                }
            }
            $save($form, $tab)->assertSessionHasNoErrors();
        }

        // An empty password field keeps it, an empty host goes back to .env.
        $save(['MAIL_HOST' => '', 'MAIL_PASSWORD' => ''])->assertSessionHasNoErrors();
        $this->assertSame('from-env.example', config('mail.mailers.smtp.host'));
        $this->assertSame('geheim-123', config('mail.mailers.smtp.password'));

        foreach (['services', 'server'] as $tab) {
            $this->actingAs($admin)->get("/admin/settings/$tab")->assertOk();
        }
        $save(['UPDATE_REPOSITORY' => 'not a repository'], 'server')->assertSessionHasErrors('UPDATE_REPOSITORY');
        $this->artisan('platform reset-config')->assertSuccessful();
        $this->assertSame(0, \App\Models\Setting::where('key', 'like', 'env.%')->count());
    }
}
