<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VisibilityTest extends TestCase
{
    public function test_every_visibility_is_enforced_on_the_server(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, 'demo', [['type' => 'text', 'config' => ['body' => 'GEHEIM']]]);

        $this->guest()->get('/demo')->assertOk()->assertSee('GEHEIM');

        $profile->update(['visibility' => 'unlisted']);
        $this->get('/demo')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringNotContainsString('/demo', $this->get('/sitemap.xml')->getContent());

        $profile->update(['visibility' => 'private']);
        $this->get('/demo')->assertNotFound();
        $this->actingAs($user)->get('/demo')->assertOk();

        $profile->update(['visibility' => 'password', 'password' => Hash::make('open-sesame')]);
        $this->guest()->get('/demo')->assertStatus(401)->assertDontSee('GEHEIM');
        $this->post('/demo/unlock', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->post('/demo/unlock', ['password' => 'open-sesame']);
        $this->get('/demo')->assertOk()->assertSee('GEHEIM');

        $profile->update(['visibility' => 'public', 'visible_from' => now()->addDay()]);
        $this->get('/demo')->assertNotFound();
    }

    public function test_drafts_stay_private_until_published(): void
    {
        $user = $this->user();
        $profile = $this->profile($user);
        $this->actingAs($user)->putJson("/profiles/{$profile->id}/draft", ['components' => [['type' => 'text', 'config' => ['body' => 'NEU']]], 'design' => []])->assertOk();

        $this->guest()->get('/demo')->assertOk()->assertDontSee('NEU');
        $this->actingAs($user)->get("/profiles/{$profile->id}/preview")->assertSee('NEU');
        $this->actingAs($user)->post("/profiles/{$profile->id}/publish");
        $this->guest()->get('/demo')->assertSee('NEU');
    }

    public function test_custom_html_is_sandboxed_and_links_are_cleaned(): void
    {
        $user = $this->user('a@example.com', 'pro');
        $this->profile($user, 'demo', [
            ['type' => 'html', 'config' => ['html' => '<script>alert(document.cookie)</script>']],
            ['type' => 'links', 'config' => ['items' => [['title' => 'Bad', 'url' => 'javascript:alert(1)', 'active' => true]]]],
        ]);

        $response = $this->guest()->get('/demo')->assertOk();
        $response->assertSee('sandbox="allow-popups"', false)->assertDontSee('<script>alert', false)->assertDontSee('javascript:alert(1)', false);
    }

    public function test_click_is_counted_and_redirects_to_the_published_target(): void
    {
        $profile = $this->profile($this->user(), 'demo', [['uid' => 'linkblock1', 'type' => 'links', 'config' => ['items' => [['title' => 'A', 'url' => 'https://example.org', 'active' => true]]]]]);

        $this->guest()->withHeader('User-Agent', 'Mozilla/5.0 Firefox/130')->get('/r/demo/linkblock1/0')->assertRedirect('https://example.org');
        $this->assertDatabaseHas('analytics_events', ['profile_id' => $profile->id, 'type' => 'click', 'browser' => 'Firefox']);
        $this->get('/r/demo/linkblock1/7')->assertNotFound();
    }

    public function test_analytics_stores_no_ip_and_honours_opt_out(): void
    {
        $this->profile($this->user());
        $this->guest()->withHeaders(['User-Agent' => 'Mozilla/5.0', 'DNT' => '1'])->get('/demo')->assertOk();
        $this->assertDatabaseCount('analytics_events', 0);
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0', 'DNT' => '0'])->get('/demo');
        $row = \Illuminate\Support\Facades\DB::table('analytics_events')->first();
        $this->assertSame(64, strlen($row->visitor));
        $this->assertStringNotContainsString('127.0.0.1', json_encode($row));
    }

    public function test_contact_form_stores_submission_and_conversion(): void
    {
        $this->profile($this->user(), 'demo', [['uid' => 'contact001', 'type' => 'contact', 'config' => ['form' => true]]]);
        $this->guest()->withHeader('User-Agent', 'Mozilla/5.0')->post('/demo/send/contact001', ['name' => 'N', 'email' => 'n@example.com', 'message' => 'Hallo', 'consent' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('submissions', ['kind' => 'contact']);
        $this->assertDatabaseHas('analytics_events', ['type' => 'conversion', 'name' => 'contact']);
    }

    public function test_empty_blocks_are_hidden_from_visitors_but_shown_in_the_preview(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, 'demo', [['type' => 'text', 'config' => []], ['type' => 'header', 'config' => ['name' => 'Sichtbar']]]);

        $this->guest()->get('/demo')->assertSee('Sichtbar')->assertDontSee('Empty block');
        $this->actingAs($user)->get("/profiles/{$profile->id}/preview")->assertSee('Empty block');
    }
}
