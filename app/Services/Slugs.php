<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Organization;
use App\Models\Page;
use App\Models\Profile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Who owns which address. Company addresses and pages at the root share one
 * namespace; employee pages are unique inside their company.
 */
class Slugs
{
    private const PATTERN = 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])$/';

    public static function make(string $text): string
    {
        return trim(Str::limit(Str::slug($text, '-', 'de'), 40, ''), '-');
    }

    public function companyRules(?Organization $current = null): array
    {
        return ['required', 'string', 'min:3', 'max:40', self::PATTERN, Rule::notIn(config('platform.reserved_slugs')),
            function (string $attribute, mixed $value, \Closure $fail) use ($current) {
                if (! $this->companyFree((string) $value, $current)) {
                    $fail(__('Diese Adresse ist bereits vergeben.'));
                }
            }];
    }

    public function companyFree(string $slug, ?Organization $current = null): bool
    {
        if (in_array($slug, config('platform.reserved_slugs'), true)) {
            return false;
        }
        $holder = Organization::where('slug', $slug)->when($current, fn ($q) => $q->whereKeyNot($current->id))->first();
        if ($holder && ! $this->canRelease($holder)) {
            return false;
        }

        return ! Profile::withoutGlobalScope('tenant')->where('namespace', 0)->where('slug', $slug)
            ->when($current, fn ($q) => $q->where('organization_id', '!=', $current->id))->exists();
    }

    /** A private account only uses its organisation slug once it publishes a website. */
    private function canRelease(Organization $holder): bool
    {
        return ! $holder->isCompany() && ! Page::withoutGlobalScope('tenant')->where('organization_id', $holder->id)->exists();
    }

    public function claim(string $slug, ?int $except = null): void
    {
        $holder = Organization::where('slug', $slug)->when($except, fn ($q) => $q->whereKeyNot($except))->first();
        $holder?->forceFill(['slug' => $slug.'-'.Str::lower(Str::random(6))])->save();
    }

    /** Rules for the address of a page belonging to $organization. */
    public function profileRules(Organization $organization, ?Profile $current = null): array
    {
        $namespace = $current ? (int) $current->namespace : ($organization->isCompany() ? $organization->id : 0);
        $unique = Rule::unique('profiles', 'slug')->where('namespace', $namespace)->ignore($current?->id);
        if ($namespace) {
            return ['required', 'string', 'min:2', 'max:60', self::PATTERN, Rule::notIn(config('platform.reserved_member_slugs')), $unique,
                function (string $attribute, mixed $value, \Closure $fail) use ($namespace, $current) {
                    if (Employee::where('organization_id', $namespace)->where('slug', $value)->where('status', '!=', 'offboarded')
                        ->where(fn ($q) => $q->whereNull('profile_id')->orWhere('profile_id', '!=', $current?->id ?? 0))->exists()) {
                        $fail(__('Diese Adresse ist bereits vergeben.'));
                    }
                }];
        }

        return ['required', 'string', 'min:3', 'max:60', self::PATTERN, Rule::notIn(config('platform.reserved_slugs')), $unique,
            function (string $attribute, mixed $value, \Closure $fail) use ($organization) {
                if (Organization::where('slug', $value)->whereIn('type', ['company', 'club'])->whereKeyNot($organization->id)->exists()) {
                    $fail(__('Diese Adresse ist bereits vergeben.'));
                }
            }];
    }

    /** A free address for an employee, e.g. anna-muster, anna-muster-2. */
    public function forEmployee(Organization $organization, string $name, ?int $ignoreEmployee = null): string
    {
        $base = self::make($name) ?: 'team';
        if (strlen($base) < 2) {
            $base .= '-1';
        }
        $taken = fn (string $slug) => in_array($slug, config('platform.reserved_member_slugs'), true)
            || Profile::withoutGlobalScope('tenant')->where('namespace', $organization->id)->where('slug', $slug)->exists()
            || Employee::where('organization_id', $organization->id)->where('slug', $slug)
                ->when($ignoreEmployee, fn ($q) => $q->whereKeyNot($ignoreEmployee))->exists();
        for ($slug = $base, $i = 2; $taken($slug); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
