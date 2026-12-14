<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Services\Access;
use App\Services\Branding;
use App\Services\Settings;
use App\Services\Workspace;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\IpUtils;

/** Installation gate, IP rules, locale, tenant context, headers and metrics. */
class Platform
{
    public function __construct(private Settings $settings, private Branding $branding, private Access $access) {}

    public function handle(Request $request, Closure $next)
    {
        $started = microtime(true);
        Tenant::set(null);

        if (! is_file(config('platform.installed_marker'))) {
            return $request->is('install', 'up') ? $next($request) : redirect('/install');
        }

        $blocked = preg_split('/[\s,]+/', (string) $this->settings->get('security.blocked_ips'), -1, PREG_SPLIT_NO_EMPTY);
        abort_if($blocked && IpUtils::checkIp((string) $request->ip(), $blocked), 403);

        $user = $request->user();
        if ($user?->suspended_at) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => __('Dieses Konto ist gesperrt.')]);
        }

        $locale = $request->query('lang') ?: $user?->locale ?: $request->getPreferredLanguage(array_keys(config('platform.locales')));
        app()->setLocale(isset(config('platform.locales')[$locale]) ? $locale : config('app.locale'));

        $organization = null;
        $panel = Workspace::panel($request);
        View::share('panel', $panel);
        if ($user) {
            $organizations = $this->access->organizations($user);
            $organization = $organizations->firstWhere('id', $user->current_organization_id) ?? $organizations->first();

            // A company address or domain decides which workspace this is.
            $slug = $request->attributes->get('company_address');
            if ($panel) {
                $organization = $organizations->firstWhere('id', $panel->id);
                if (! $organization && ! $user->is_super_admin) {
                    Auth::guard('web')->logout();
                    $request->session()->invalidate();

                    return redirect('/login')->withErrors(['email' => __('Dein Konto gehört nicht zu :org.', ['org' => $panel->name])]);
                }
            } elseif ($slug) {
                $organization = $organizations->first(fn ($o) => $o->slug === $slug && $o->isCompany());
                abort_unless($organization, 404);
            }
            if ($organization && ($panel || $slug) && $organization->id !== $user->current_organization_id) {
                $user->forceFill(['current_organization_id' => $organization->id])->save();
            }
            abort_if($organization?->suspended_at, 403, __('Diese Organisation ist gesperrt.'));
            Tenant::set($organization);
            View::share('organizations', $organizations);
            View::share('permissions', $organization ? $this->access->permissions($user, $organization) : []);
        }
        View::share('organization', $organization);
        View::share('brand', $this->branding->for($organization));

        $response = $this->canonical($request, $organization) ?? $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
            // Alpine evaluates expressions, hence unsafe-eval. All user content is escaped.
            $headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-eval' 'nonce-".csp_nonce()."' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; media-src 'self' blob:; font-src 'self' data:; connect-src 'self' https:; frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com https://open.spotify.com; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
        }
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        rescue(function () use ($response, $started) {
            Cache::add('metrics.requests', 0, 3600);
            Cache::add('metrics.time', 0, 3600);
            Cache::add('metrics.errors', 0, 3600);
            Cache::increment('metrics.requests');
            Cache::increment('metrics.time', (int) ((microtime(true) - $started) * 1000));
            if ($response->getStatusCode() >= 500) {
                Cache::increment('metrics.errors');
            }
        }, null, false);

        return $response;
    }

    /** /company/… is only the internal name; show the address with the company in it. */
    private function canonical(Request $request, ?Organization $organization)
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->attributes->has('company_address')
            || ! $request->is('company', 'company/*') || $request->is('company/new') || ! $organization?->isCompany() || ! $organization->slug
            || ! $this->access->allows($request->user(), $organization, 'members.manage')) {
            return null;
        }
        $request->session()->reflash();
        $query = $request->getQueryString();

        return redirect(Workspace::base($organization, $request).substr($request->path(), strlen('company')).($query ? "?$query" : ''));
    }
}
