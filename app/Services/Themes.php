<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Theme;
use Illuminate\Support\Collection;

/**
 * Themes are maintained by the platform. Premium ones need a plan that
 * includes them. Older themes of an organisation stay usable for it.
 */
class Themes
{
    public function __construct(private PlanLimits $limits) {}

    /** Everything an organisation gets to see, with "locked" set where its plan does not allow it. */
    public function for(Organization $organization): Collection
    {
        $premium = $this->limits->has($organization, 'premium_themes');

        return Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
            ->orderBy('premium')->orderBy('id')->get()
            ->each(fn (Theme $theme) => $theme->setAttribute('locked', $theme->premium && ! $premium));
    }

    public function usable(Organization $organization, mixed $id): ?Theme
    {
        return $id ? $this->for($organization)->first(fn ($theme) => $theme->id === (int) $id && ! $theme->locked) : null;
    }

    /** Validation rule for a theme_id field; keeping the current theme is always allowed. */
    public function rule(Organization $organization, ?int $current = null): array
    {
        return ['nullable', function (string $attribute, mixed $value, \Closure $fail) use ($organization, $current) {
            if ((int) $value !== $current && ! $this->usable($organization, $value)) {
                $fail(__('Dieses Theme ist in deinem Tarif nicht enthalten.'));
            }
        }];
    }
}
