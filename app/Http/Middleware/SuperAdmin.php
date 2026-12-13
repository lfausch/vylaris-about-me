<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class SuperAdmin
{
    public function __construct(private Settings $settings) {}

    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->is_super_admin, 403);
        $allowed = preg_split('/[\s,]+/', (string) $this->settings->get('security.admin_ips'), -1, PREG_SPLIT_NO_EMPTY);
        abort_if($allowed && ! IpUtils::checkIp((string) $request->ip(), $allowed), 403);
        // Platform administration is deliberately not tenant scoped.
        Tenant::set(null);

        return $next($request);
    }
}
