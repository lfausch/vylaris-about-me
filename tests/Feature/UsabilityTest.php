<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Companies;
use Tests\TestCase;

class UsabilityTest extends TestCase
{
    public function test_registering_needs_the_password_only_once(): void
    {
        $this->post('/register', ['type' => 'personal', 'name' => 'Petra', 'email' => 'petra@example.com', 'password' => 'secret-password-9', 'consent' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull(User::where('email', 'petra@example.com')->first());
    }

    public function test_a_new_page_shows_the_first_steps_until_it_is_online(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, publish: false);
        $this->actingAs($user)->get("/profiles/{$profile->id}/edit")->assertOk()->assertSee(__('So wird deine Seite fertig'));
        $this->post("/profiles/{$profile->id}/publish")->assertSessionHas('published');
        $this->get("/profiles/{$profile->id}/edit")->assertSee(__('Deine Seite ist online'))->assertDontSee(__('So wird deine Seite fertig'));
    }

    public function test_the_appearance_menu_waits_for_the_setup_assistant(): void
    {
        $user = $this->user();
        $company = app(Companies::class)->create($user, 'company', 'Holz AG', 'holz-ag');
        $user->update(['current_organization_id' => $company->id]);
        $this->actingAs($user)->get('/holz-ag/verwaltung')->assertOk()->assertSee(__('Weiter einrichten'))->assertDontSee('/verwaltung/rules"', false);

        $company->updateCompany(['setup_done' => true]);
        $this->get('/holz-ag/verwaltung')->assertOk()->assertSee('/verwaltung/rules"', false)->assertDontSee(__('Weiter einrichten'));
    }
}
