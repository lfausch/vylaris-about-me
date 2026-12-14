<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A fresh upload has no APP_KEY yet; the web installer writes this one into .env.
        if (! config('app.key') && ! is_file(config('platform.installed_marker'))) {
            $file = storage_path('app/.install-key');
            is_file($file) || file_put_contents($file, 'base64:'.base64_encode(random_bytes(32)), LOCK_EX);
            config(['app.key' => trim(file_get_contents($file))]);
        }
    }

    public function boot(): void
    {
        // Values saved in the administration win over .env.
        if (is_file(config('platform.installed_marker'))) {
            rescue(fn () => app(\App\Services\ServerConfig::class)->apply(), null, false);
        }

        if ($proxies = config('platform.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(30)->by($r->ip()),
        ]);
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        RateLimiter::for('beacon', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->currentAccessToken()?->id ?? $r->ip()));

        Event::listen(Login::class, fn (Login $e) => app(Audit::class)->log('login', 'login', [], $e->user->getAuthIdentifier()));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && app(Audit::class)->log('login', 'logout', [], $e->user->getAuthIdentifier()));
        Event::listen(Failed::class, fn (Failed $e) => app(Audit::class)->log('security', 'login.failed', [
            'email' => $e->credentials['email'] ?? null,
        ], $e->user?->getAuthIdentifier()));
    }
}
