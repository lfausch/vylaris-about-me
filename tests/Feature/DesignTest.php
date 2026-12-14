<?php

namespace Tests\Feature;

use App\Models\Theme;
use Tests\TestCase;

class DesignTest extends TestCase
{
    private function tokens(): array
    {
        return config('themes.default');
    }

    public function test_only_the_platform_maintains_themes(): void
    {
        $user = $this->user('a@example.com', 'business');
        $this->actingAs($user)->get('/admin/themes')->assertForbidden();
        $this->post('/admin/themes', ['name' => 'Mine', 'tokens' => $this->tokens()])->assertForbidden();
        $this->post('/themes', ['name' => 'Mine', 'tokens' => $this->tokens()])->assertStatus(405);

        $user->forceFill(['is_super_admin' => true])->save();
        $this->post('/admin/themes', ['name' => 'Ours', 'tokens' => $this->tokens(), 'premium' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Theme::where('name', 'Ours')->firstOrFail()->premium);
    }

    public function test_premium_themes_need_a_plan_that_includes_them(): void
    {
        $premium = Theme::where('premium', true)->firstOrFail();
        $free = $this->user('free@example.com');
        $profile = $this->profile($free, 'free-one');
        $this->actingAs($free)->get('/design')->assertOk()->assertSee($premium->name);
        $this->put("/design/{$profile->id}", ['theme_id' => $premium->id])->assertSessionHasErrors('theme_id');
        $this->assertNull($profile->fresh()->theme_id);

        $pro = $this->guest()->user('pro@example.com', 'pro');
        $profile = $this->profile($pro, 'pro-one');
        $this->actingAs($pro)->put("/design/{$profile->id}", ['theme_id' => $premium->id])->assertSessionHasNoErrors();
        $this->assertSame($premium->id, $profile->fresh()->theme_id);
    }

    public function test_own_choices_override_the_theme_after_publishing(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, 'mine', [['type' => 'links', 'config' => ['items' => [['title' => 'A', 'url' => 'https://a.example', 'active' => true]]]]]);
        $this->actingAs($user)->put("/design/{$profile->id}", [
            'primary' => '#ff0000', 'links' => 'grid', 'corners' => 'pill', 'effect' => 'snow', 'ring' => '1', 'font' => 'nonsense',
        ])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('font', $profile->fresh()->design);
        $this->post("/profiles/{$profile->id}/publish");
        $this->guest()->get('/mine')->assertOk()->assertSee('--t-primary: #ff0000', false)
            ->assertSee('links-grid', false)->assertSee('corners-pill', false)->assertSee('data-effect="snow"', false);
    }

    public function test_a_stranger_cannot_change_a_design(): void
    {
        $owner = $this->user();
        $profile = $this->profile($owner, 'mine');
        $this->guest()->actingAs($this->user('b@example.com'))->put("/design/{$profile->id}", ['links' => 'grid'])->assertNotFound();
    }
}
