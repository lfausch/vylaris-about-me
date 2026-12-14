<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Profile;

/** Sitemap and robots.txt. */
class SiteController extends Controller
{
    public function sitemap()
    {
        $urls = [];
        $profiles = Profile::withoutGlobalScope('tenant')->where('visibility', 'public')->whereNotNull('published_version_id')
            ->whereNull('suspended_at')->whereNull('visible_until')
            ->where(fn ($q) => $q->whereNull('visible_from')->orWhere('visible_from', '<=', now()));
        foreach ($profiles->with('organization')->lazy() as $profile) {
            if (empty($profile->seo['noindex']) && $profile->organization->isLive()) {
                $urls[url($profile->path())] = $profile->published_at;
            }
        }
        foreach (Organization::whereIn('type', ['company', 'club'])->whereNotNull('approved_at')->whereNull('suspended_at')->limit(20000)->get() as $company) {
            $urls[url($company->slug)] ??= $company->updated_at;
        }

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /dashboard\nDisallow: /admin\nDisallow: /api/\nDisallow: /install\nSitemap: ".url('sitemap.xml')."\n")
            ->header('Content-Type', 'text/plain');
    }
}
