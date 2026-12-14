<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\Organization;
use Illuminate\Http\Request;

/**
 * Where a company is administered: at /{company}/verwaltung on the platform,
 * or on a domain of its own that is verified and not used for a single page.
 */
class Workspace
{
    /** The company whose own domain this request came in on. */
    public static function panel(Request $request): ?Organization
    {
        $host = $request->getHost();
        if ($host === parse_url((string) config('app.url'), PHP_URL_HOST)) {
            return null;
        }
        $domain = Domain::withoutGlobalScope('tenant')->where('host', $host)->whereNotNull('verified_at')->whereNull('profile_id')
            ->whereHas('organization', fn ($q) => $q->whereIn('type', ['company', 'club'])->whereNull('suspended_at'))->first();

        return $domain?->organization;
    }

    /** Path of the administration as it should appear in the address bar. */
    public static function base(Organization $organization, Request $request): string
    {
        return self::panel($request) ? '/verwaltung' : "/{$organization->slug}/verwaltung";
    }
}
