<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

/**
 * RBAC with inheritance: a role held in an ancestor organisation also applies
 * to every descendant.
 */
class Access
{
    public function permissions(User $user, Organization $organization): array
    {
        return Membership::with('role')
            ->where('user_id', $user->id)
            ->whereIn('organization_id', $organization->lineage())
            ->get()
            ->flatMap(fn (Membership $m) => $m->role->permissions)
            ->unique()->values()->all();
    }

    public function allows(User $user, Organization $organization, string $permission): bool
    {
        $granted = $this->permissions($user, $organization);

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    /** Organisations the user can act in, including inherited children. */
    public function organizations(User $user)
    {
        $ids = [];
        foreach (Membership::with('organization')->where('user_id', $user->id)->get() as $m) {
            $ids = array_merge($ids, $m->organization->subtree());
        }

        return Organization::whereIn('id', array_unique($ids))->orderByDesc('is_personal')->orderBy('name')->get();
    }

    /** Nobody may hand out rights they do not hold themselves. */
    public function canGrant(User $user, Organization $organization, array $permissions): bool
    {
        $own = $this->permissions($user, $organization);

        return in_array('*', $own, true) || array_diff($permissions, $own) === [];
    }
}
