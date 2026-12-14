<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Organization;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Accounts
{
    public function systemRole(string $key): Role
    {
        $definition = config("platform.system_roles.$key");

        return Role::firstOrCreate(
            ['organization_id' => null, 'key' => $key],
            ['name' => $definition['name'], 'permissions' => $definition['permissions']],
        );
    }

    /** Creates the user together with their personal workspace. */
    public function register(array $data, ?int $resellerId = null): User
    {
        return DB::transaction(function () use ($data, $resellerId) {
            $user = User::create($data);
            $org = $this->createOrganization($user, $user->name, ['is_personal' => true, 'reseller_id' => $resellerId]);
            $user->forceFill(['current_organization_id' => $org->id])->save();

            return $user;
        });
    }

    public function createOrganization(User $owner, string $name, array $attributes = []): Organization
    {
        return DB::transaction(function () use ($owner, $name, $attributes) {
            $slug = $attributes['slug'] ?? null;
            if (! $slug) {
                $slug = Str::slug($name) ?: 'org';
                $taken = Organization::where('slug', $slug)->exists() || in_array($slug, config('platform.reserved_slugs'), true)
                    || Profile::withoutGlobalScope('tenant')->where('namespace', 0)->where('slug', $slug)->exists();
                $slug = $taken ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
            }
            $attributes += ['type' => empty($attributes['is_personal']) ? 'company' : 'personal'];
            // The platform administration does not have to approve itself.
            if ($owner->is_super_admin) {
                $attributes += ['approved_at' => now()];
            }
            $organization = Organization::create(['name' => $name, 'slug' => $slug] + $attributes);
            Membership::create(['organization_id' => $organization->id, 'user_id' => $owner->id, 'role_id' => $this->systemRole('owner')->id]);

            return $organization;
        });
    }

    public function autoJoin(User $user, Organization $organization): void
    {
        Membership::firstOrCreate(['organization_id' => $organization->id, 'user_id' => $user->id], ['role_id' => $this->systemRole('viewer')->id]);
    }
}
