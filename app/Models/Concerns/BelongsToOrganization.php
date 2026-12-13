<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes every query to the active tenant. Because route model binding runs
 * through the same scope, foreign ids resolve to 404.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            if ($id = Tenant::id()) {
                $query->where($query->getModel()->qualifyColumn('organization_id'), $id);
            }
        });

        static::creating(function ($model) {
            $model->organization_id ??= Tenant::id();
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
