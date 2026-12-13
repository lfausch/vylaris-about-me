<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Support\Tenant;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    public function test_foreign_profiles_are_not_found_in_the_web_interface(): void
    {
        $owner = $this->user();
        $other = $this->user('b@example.com');
        $profile = $this->profile($owner);

        $this->actingAs($other)->get("/profiles/{$profile->id}/edit")->assertNotFound();
        $this->actingAs($other)->putJson("/profiles/{$profile->id}/draft", ['components' => [], 'design' => []])->assertNotFound();
        $this->actingAs($other)->delete("/profiles/{$profile->id}")->assertNotFound();
        Tenant::set(null);
        $this->assertNotNull(Profile::find($profile->id));
    }

    public function test_api_keys_only_reach_their_own_organisation(): void
    {
        $owner = $this->user('a@example.com', 'pro');
        $other = $this->user('b@example.com', 'pro');
        $profile = $this->profile($owner);
        $token = $other->createToken('k', ['profiles:read', 'profiles:write']);
        $token->accessToken->forceFill(['organization_id' => $this->org($other)->id])->save();
        Tenant::set(null);

        $this->withToken($token->plainTextToken)->getJson('/api/v1/profiles')->assertOk()->assertJsonPath('meta.total', 0);
        $this->withToken($token->plainTextToken)->getJson("/api/v1/profiles/{$profile->id}")->assertNotFound()->assertJsonPath('error.code', 'not_found');
    }

    public function test_api_scopes_and_plan_are_enforced(): void
    {
        $user = $this->user('a@example.com', 'pro');
        $token = $user->createToken('k', ['profiles:read']);
        $token->accessToken->forceFill(['organization_id' => $this->org($user)->id])->save();

        $this->withToken($token->plainTextToken)->postJson('/api/v1/profiles', ['title' => 'X', 'slug' => 'xyz'])->assertForbidden();
        $this->org($user)->forceFill(['plan_id' => null])->save();
        $this->withToken($token->plainTextToken)->getJson('/api/v1/profiles')->assertForbidden();
    }

    public function test_foreign_organisation_cannot_be_selected(): void
    {
        $owner = $this->user();
        $other = $this->user('b@example.com');

        $this->actingAs($other)->post('/organizations/'.$this->org($owner)->id.'/switch')->assertForbidden();
    }
}
