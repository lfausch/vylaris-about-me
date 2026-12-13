<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Membership;
use App\Services\Access;
use App\Services\Accounts;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    private function member(string $role)
    {
        $owner = $this->user('owner@example.com', 'business');
        $org = app(Accounts::class)->createOrganization($owner, 'Verein', ['plan_id' => $this->org($owner)->plan_id]);
        $member = $this->user('member@example.com');
        Membership::create(['organization_id' => $org->id, 'user_id' => $member->id, 'role_id' => app(Accounts::class)->systemRole($role)->id]);
        $member->forceFill(['current_organization_id' => $org->id])->save();
        $owner->forceFill(['current_organization_id' => $org->id])->save();

        return [$owner, $member, $org];
    }

    public function test_viewer_cannot_edit_or_administer(): void
    {
        [, $viewer] = $this->member('viewer');
        $this->actingAs($viewer)->get('/profiles')->assertOk();
        $this->actingAs($viewer)->post('/profiles', ['title' => 'X', 'slug' => 'xyz', 'kind' => 'personal'])->assertForbidden();
        $this->actingAs($viewer)->get('/organization')->assertForbidden();
        $this->actingAs($viewer)->get('/billing')->assertForbidden();
        $this->actingAs($viewer)->get('/admin')->assertForbidden();
    }

    public function test_admin_cannot_grant_more_than_they_hold(): void
    {
        [, $admin] = $this->member('admin');
        $owner = app(Accounts::class)->systemRole('owner');
        $this->actingAs($admin)->post('/organization/invitations', ['email' => 'x@example.com', 'role_id' => $owner->id])->assertForbidden();
        $this->assertSame(0, Invitation::count());
    }

    public function test_roles_are_inherited_by_sub_organisations(): void
    {
        [, $editor, $org] = $this->member('editor');
        $child = app(Accounts::class)->createOrganization($this->user('c@example.com'), 'Sektion', ['parent_id' => $org->id]);
        $this->assertTrue(app(Access::class)->allows($editor, $child, 'profiles.edit'));
        $this->assertFalse(app(Access::class)->allows($editor, $child, 'billing.manage'));
        $this->assertFalse(app(Access::class)->allows($editor, $this->org($this->user('d@example.com')), 'profiles.view'));
    }

    public function test_invitation_is_bound_to_the_address_and_expires(): void
    {
        [$owner] = $this->member('viewer');
        $role = app(Accounts::class)->systemRole('editor');
        $link = $this->actingAs($owner)->post('/organization/invitations', ['email' => 'new@example.com', 'role_id' => $role->id])->getSession()->get('invite_link');
        $token = basename($link);

        $this->actingAs($this->user('other@example.com'))->post("/invite/$token")->assertForbidden();
        $invited = $this->user('new@example.com');
        $this->travel(8)->days();
        $this->actingAs($invited)->post("/invite/$token")->assertStatus(410);
        $this->travelBack();
        $this->actingAs($invited)->post("/invite/$token")->assertRedirect('/dashboard');
        $this->assertTrue(Membership::where('user_id', $invited->id)->where('role_id', $role->id)->exists());
    }
}
