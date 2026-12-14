<?php

namespace App\Http\Controllers;

use App\Models\NavigationItem;
use App\Models\Organization;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Redirect;
use App\Services\Analytics;
use App\Services\Branding;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Public CMS sites under /site/{organisation}, sitemap, robots, status. */
class SiteController extends Controller
{
    private function organization(string $slug): Organization
    {
        $organization = Organization::where('slug', $slug)->whereNull('suspended_at')->firstOrFail();
        $member = auth()->user() && app(\App\Services\Access::class)->allows(auth()->user(), $organization, 'profiles.view');
        abort_unless($organization->isLive() || $member, 404);

        return $organization;
    }

    public function show(Request $request, Analytics $analytics, string $org, string $path = '')
    {
        $organization = $this->organization($org);
        Tenant::set($organization);
        if ($redirect = Redirect::where('from_path', trim($path, '/'))->first()) {
            return redirect()->away($redirect->to_url, $redirect->status);
        }
        if ($path === '' || $path === 'blog') {
            $home = $path === '' ? Page::live()->where('slug', 'home')->first() : null;
            if (! $home) {
                $posts = Page::live()->where('type', 'post')
                    ->when($request->query('term'), fn ($q, $v) => $q->whereHas('terms', fn ($t) => $t->where('slug', $v)))
                    ->latest('publish_at')->latest('id')->paginate(10);

                return $this->render($organization, null, posts: $posts);
            }
            $page = $home;
        } else {
            $query = Page::live()->where('slug', $path);
            $page = (clone $query)->where('locale', app()->getLocale())->first() ?? $query->firstOrFail();
        }
        $analytics->record($request, $organization->id, 'view', ['page_id' => $page->id]);

        return $this->render($organization, $page);
    }

    public function render(Organization $organization, ?Page $page, bool $preview = false, $posts = null)
    {
        Tenant::set($organization);
        $noindex = $preview || ! empty($page?->seo['noindex']);

        return response()->view('public.site', [
            'org' => $organization,
            'page' => $page,
            'posts' => $posts,
            'preview' => $preview,
            'noindex' => $noindex,
            'html' => $page ? Str::markdown((string) $page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) : '',
            'navigation' => NavigationItem::orderBy('position')->get(),
            'brand' => app(Branding::class)->for($organization),
            'theme' => ($page?->theme_id ? \App\Models\Theme::find($page->theme_id)?->tokens : []) + config('themes.default'),
        ])->header('X-Robots-Tag', $noindex ? 'noindex, nofollow' : 'index, follow');
    }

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
        foreach (Page::withoutGlobalScope('tenant')->with('organization')->live()->limit(20000)->get() as $page) {
            if (empty($page->seo['noindex']) && $page->organization->isLive()) {
                $urls[url("site/{$page->organization->slug}/{$page->slug}")] = $page->updated_at;
            }
        }

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /dashboard\nDisallow: /admin\nDisallow: /api/\nDisallow: /install\nSitemap: ".url('sitemap.xml')."\n")
            ->header('Content-Type', 'text/plain');
    }
}
