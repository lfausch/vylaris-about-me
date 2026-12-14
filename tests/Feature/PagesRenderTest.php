<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Smoke test: every screen renders for a user who may see it. */
class PagesRenderTest extends TestCase
{
    public function test_all_screens_render(): void
    {
        $user = $this->user('a@example.com', 'business');
        $user->forceFill(['is_super_admin' => true])->save();
        $profile = $this->profile($user, 'demo', array_map(fn ($t) => ['type' => $t, 'config' => []], array_keys(config('components'))));
        $org = app(\App\Services\Accounts::class)->createOrganization($user, 'Firma', ['is_reseller' => true, 'plan_id' => $this->org($user)->plan_id]);

        $pages = ['/dashboard', '/profiles?all=1', '/design', '/admin/themes', '/library', '/analytics', '/inbox', '/integrations', '/automations', '/organization', '/billing', '/developers', '/account', '/notifications', '/status', '/legal/imprint',
            '/admin', '/admin/users', '/admin/organizations', '/admin/plans', '/admin/billing', '/admin/licenses', '/admin/settings', '/admin/logs', '/admin/backups', '/admin/moderation', '/admin/updates', '/admin/plugins'];
        foreach ($pages as $page) {
            $this->actingAs($user)->get($page)->assertOk();
        }
        $this->actingAs($user)->get("/profiles/{$profile->id}/edit")->assertOk();
        $this->actingAs($user)->get("/profiles/{$profile->id}/preview")->assertOk();
        $this->actingAs($user)->get('/analytics/export/csv')->assertOk();
        $this->actingAs($user)->get('/analytics/export/pdf')->assertOk();

        $user->forceFill(['current_organization_id' => $org->id])->save();
        $this->actingAs($user)->get('/reseller')->assertOk();
        $this->guest()->get('/demo')->assertOk();
        foreach (['/', '/login', '/register', '/password/forgot', '/developers', '/sitemap.xml', '/robots.txt', '/demo/report'] as $page) {
            $this->get($page)->assertOk();
        }
    }
}
