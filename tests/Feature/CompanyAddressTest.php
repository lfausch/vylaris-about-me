<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Organization;
use Tests\TestCase;

class CompanyAddressTest extends TestCase
{
    private function company(): array
    {
        $owner = $this->user('boss@alpen.ch', 'business');
        $company = app(\App\Services\Companies::class)->create($owner, 'company', 'Alpen AG', 'alpen');
        $company->forceFill(['approved_at' => now(), 'plan_id' => $this->org($owner)->plan_id])->save();

        return [$owner->fresh(), $company];
    }

    public function test_the_company_has_its_own_sign_in(): void
    {
        [$owner] = $this->company();
        $this->guest()->get('/alpen/login')->assertOk()->assertSee('Alpen AG');
        $this->post('/login', ['email' => 'boss@alpen.ch', 'password' => 'secret-password-1'])->assertRedirect(url('alpen/start'));
        $this->get('/alpen/start')->assertRedirect('/alpen/verwaltung');
        $this->get('/nobody/login')->assertNotFound();
    }

    public function test_the_administration_carries_the_company_name(): void
    {
        [$owner] = $this->company();
        $this->actingAs($owner)->get('/company/team?x=1')->assertRedirect('/alpen/verwaltung/team?x=1');
        $this->get('/alpen/verwaltung')->assertOk()->assertSee('href="/alpen/verwaltung/team"', false);
        $this->get('/alpen/verwaltung/team')->assertOk();
        $this->get('/alpen/verwaltung/design')->assertOk();
        $this->guest()->get('/alpen/verwaltung')->assertRedirect('/alpen/login');
        $this->actingAs($this->user('other@example.com'))->get('/alpen/verwaltung')->assertNotFound();
    }

    public function test_an_own_domain_serves_sign_in_and_administration(): void
    {
        [$owner, $company] = $this->company();
        Domain::withoutGlobalScope('tenant')->create(['organization_id' => $company->id, 'host' => 'team.alpen.ch', 'token' => 'x', 'verified_at' => now()]);

        $this->guest()->get('http://team.alpen.ch/')->assertRedirect('/login');
        $this->get('http://team.alpen.ch/login')->assertOk()->assertSee('Alpen AG')->assertDontSee('/register');
        $this->actingAs($owner)->get('http://team.alpen.ch/company')->assertRedirect('http://team.alpen.ch/verwaltung');
        $this->get('http://team.alpen.ch/verwaltung')->assertOk()->assertSee('href="/verwaltung/team"', false);

        $this->guest()->actingAs($this->user('other@example.com'))->get('http://team.alpen.ch/dashboard')->assertRedirect('http://team.alpen.ch/login');
        $this->assertGuest();
    }
}
