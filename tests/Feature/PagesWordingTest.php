<?php

namespace Tests\Feature;

use Tests\TestCase;

class PagesWordingTest extends TestCase
{
    public function test_a_single_private_page_opens_directly_and_keeps_every_action(): void
    {
        $user = $this->user();
        $profile = $this->profile($user);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee(__('Meine Seite'));
        $this->get('/profiles')->assertRedirect("/profiles/{$profile->id}/edit");
        $this->get("/profiles/{$profile->id}/edit")->assertOk()
            ->assertSee('/profiles?all=1&new=1', false)->assertSee("/profiles/{$profile->id}/share")->assertSee(__('Seite löschen'));
        $this->get('/profiles?all=1&new=1')->assertOk()->assertSee(__('Neue Seite'));

        $this->profile($user, 'zwei');
        $this->get('/profiles')->assertOk()->assertSee(__('Meine Seiten'));
    }
}
