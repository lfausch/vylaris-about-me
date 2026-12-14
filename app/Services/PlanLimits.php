<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\Employee;
use App\Models\Media;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Profile;
use Illuminate\Validation\ValidationException;

/** Central, server side enforcement of plan restrictions. */
class PlanLimits
{
    public function __construct(private Licensing $licensing) {}

    /** Sub organisations share the plan of their root. */
    public function root(Organization $organization): Organization
    {
        $ids = $organization->lineage();

        return count($ids) > 1 ? Organization::find(end($ids)) : $organization;
    }

    public function plan(Organization $organization): ?Plan
    {
        $root = $this->root($organization);
        if (config('platform.mode') === 'self-hosted') {
            $slug = $this->licensing->status()['plan'] ?? null;
            $licensed = $slug ? Plan::whereNull('reseller_id')->where('slug', $slug)->first() : null;
            if ($licensed) {
                return $licensed;
            }

            return $this->fallback(null);
        }

        return $root->plan ?? $this->fallback($root->reseller_id);
    }

    private function fallback(?int $resellerId): ?Plan
    {
        return Plan::where('reseller_id', $resellerId)->where('is_default', true)->first()
            ?? Plan::whereNull('reseller_id')->where('is_default', true)->first();
    }

    public function limit(Organization $organization, string $key): ?int
    {
        // The platform admin may grant a single company more employee seats.
        if ($key === 'employees' && ($own = $this->root($organization)->employee_limit) !== null) {
            return (int) $own;
        }
        $value = $this->plan($organization)?->limits[$key] ?? null;

        return $value === null || $value === '' ? null : (int) $value;
    }

    public function has(Organization $organization, string $feature): bool
    {
        $plan = $this->plan($organization);

        return $plan === null || (bool) ($plan->limits[$feature] ?? false);
    }

    public function usage(Organization $organization, string $key): int
    {
        $ids = $this->root($organization)->subtree();

        return match ($key) {
            // Employee pages and employee accounts are counted as seats, not twice.
            'profiles' => Profile::withoutGlobalScope('tenant')->whereIn('organization_id', $ids)
                ->whereNotIn('id', Employee::whereIn('organization_id', $ids)->whereNotNull('profile_id')->select('profile_id'))->count(),
            'members' => Membership::whereIn('organization_id', $ids)
                ->whereHas('role', fn ($q) => $q->whereNull('key')->orWhere('key', '!=', 'member'))->distinct()->count('user_id'),
            'employees' => Employee::whereIn('organization_id', $ids)->whereIn('status', Employee::COUNTED)->count(),
            'storage_mb' => (int) ceil(Media::withoutGlobalScope('tenant')->withTrashed()->whereIn('organization_id', $ids)->sum('size') / 1048576),
            'domains' => Domain::withoutGlobalScope('tenant')->whereIn('organization_id', $ids)->count(),
            default => 0,
        };
    }

    public function ensureRoom(Organization $organization, string $key, int $add = 1): void
    {
        $limit = $this->limit($organization, $key);
        if ($limit !== null && $this->usage($organization, $key) + $add > $limit) {
            throw ValidationException::withMessages([
                'limit' => __('Das Limit deines Tarifs ist erreicht: :what (:limit).', [
                    'what' => __(config("platform.limits.$key")), 'limit' => $limit,
                ]),
            ]);
        }
    }

    public function ensureFeature(Organization $organization, string $feature): void
    {
        abort_unless($this->has($organization, $feature), 403, __('Diese Funktion ist in deinem Tarif nicht enthalten.'));
    }
}
