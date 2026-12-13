<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Organization;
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
            $slug = Str::slug($name) ?: 'org';
            $organization = Organization::create($attributes + [
                'name' => $name,
                'slug' => Organization::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(6)) : $slug,
            ]);
            Membership::create(['organization_id' => $organization->id, 'user_id' => $owner->id, 'role_id' => $this->systemRole('owner')->id]);

            return $organization;
        });
    }

    /** Verified company domains add matching users automatically. */
    public function autoJoin(User $user): void
    {
        if (! $user->email_verified_at) {
            return;
        }
        $domain = Str::lower(Str::after($user->email, '@'));
        $organizations = Organization::where('email_domain', $domain)->where('domain_auto_join', true)->whereNotNull('domain_verified_at')->get();
        foreach ($organizations as $organization) {
            Membership::firstOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $user->id],
                ['role_id' => $this->systemRole('viewer')->id],
            );
        }
    }
}
