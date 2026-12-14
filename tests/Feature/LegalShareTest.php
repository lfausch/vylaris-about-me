<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Services\Legal;
use App\Services\Settings;
use Tests\TestCase;

class LegalShareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'de-CH');
    }

    private function operator(): void
    {
        $s = app(Settings::class);
        foreach (['name' => 'Beispiel Verein', 'address' => "Testweg 1\n9000 St. Gallen", 'email' => 'hallo@example.org'] as $key => $value) {
            $s->set("operator.$key", $value);
        }
    }

    private function company(): User
    {
        $this->guest()->post('/register', ['type' => 'company', 'company_name' => 'Muster AG', 'company_slug' => 'muster', 'name' => 'Berta Boss',
            'email' => 'berta@muster.ch', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1', 'consent' => '1'])
            ->assertRedirect('/company/setup');
        $user = User::where('email', 'berta@muster.ch')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    public function test_legal_texts_appear_only_with_operator_details(): void
    {
        $this->get('/legal/imprint')->assertOk()->assertSee('noch nicht hinterlegt');

        $this->operator();
        foreach (array_keys(Legal::DOCS) as $doc) {
            $this->get("/legal/$doc")->assertOk()->assertSee('Beispiel Verein');
            $this->assertDoesNotMatchRegularExpression('/\{[a-z_]+\}/', app(Legal::class)->text($doc));
        }
        $this->get('/legal/terms')->assertSee('Gerichtsstand ist St. Gallen');
        $this->get('/legal/privacy')->assertSee('<table>', false);

        app(Settings::class)->set('brand.imprint', 'Eigener Text');
        $this->get('/legal/imprint')->assertSee('Eigener Text')->assertDontSee('Beispiel Verein');
    }

    public function test_only_the_super_admin_stores_operator_details(): void
    {
        $user = $this->company();
        $data = ['name' => 'Beispiel Verein', 'address' => 'Testweg 1', 'email' => 'hallo@example.org'];
        $this->actingAs($user)->post('/admin/operator', $data)->assertForbidden();

        $user->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($user)->post('/admin/operator', $data)->assertSessionHasNoErrors();
        $this->assertTrue(app(Legal::class)->complete());
        $this->actingAs($user)->get('/admin/settings/legal')->assertOk()->assertSee('Beispiel Verein');
    }

    public function test_companies_accept_the_processing_agreement(): void
    {
        $this->operator();
        $user = $this->company();
        $organization = Organization::where('slug', 'muster')->firstOrFail();
        $this->assertNotNull($organization->dpa_accepted_at);
        $this->assertNotNull($user->fresh()->terms_version);

        // Companies that existed before are asked in their dashboard.
        $organization->forceFill(['dpa_accepted_at' => null, 'dpa_version' => null])->save();
        $this->actingAs($user)->followingRedirects()->get('/company')->assertSee('Für die Organisation akzeptieren');
        $this->actingAs($user)->post('/company/dpa')->assertSessionHasNoErrors();
        $this->assertSame(app(Legal::class)->version('dpa'), $organization->fresh()->dpa_version);
        $this->actingAs($user)->post('/company', ['type' => 'club', 'company_name' => 'Zweiter', 'company_slug' => 'zweiter'])->assertSessionHasErrors('dpa');
    }

    public function test_share_tools_statistics_and_export(): void
    {
        $boss = $this->company();
        $this->actingAs($boss)->post('/company/team', ['name' => '=Anna Müller', 'email' => 'anna@muster.ch', 'job_title' => 'Verkauf'])->assertSessionHasNoErrors();
        $employee = \App\Models\Employee::where('email', 'anna@muster.ch')->firstOrFail();

        $this->actingAs($boss)->followingRedirects()->get("/company/team/{$employee->id}/share")->assertOk()->assertSee('utm_source=signature', false)->assertSee('<svg', false);
        $this->actingAs($boss)->followingRedirects()->get("/company/team/{$employee->id}/share?download=svg")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $png = $this->actingAs($boss)->followingRedirects()->get("/company/team/{$employee->id}/share?download=png")->assertOk();
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        $this->actingAs($boss)->get("/profiles/{$employee->profile_id}/share")->assertOk();
        $this->actingAs($boss)->followingRedirects()->get("/company/team/{$employee->id}/share?card=print")->assertOk()->assertSee('business-card', false)->assertDontSee('<nav', false);

        $csv = $this->actingAs($boss)->get('/verwaltung/team/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=Anna", $csv);
        $this->assertStringContainsString('anna@muster.ch', $csv);
        $this->actingAs($boss)->followingRedirects()->get('/company')->assertOk();

        $this->guest()->get("/company/team/{$employee->id}/share")->assertRedirect('/login');
        $this->guest()->get('/')->assertOk()->assertSee('/register?type=club', false);
    }
}
