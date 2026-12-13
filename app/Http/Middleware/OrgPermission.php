<?php

namespace App\Http\Middleware;

use App\Services\Access;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class OrgPermission
{
    public function __construct(private Access $access) {}

    public function handle(Request $request, Closure $next, string $permission)
    {
        abort_unless(Tenant::get() && $this->access->allows($request->user(), Tenant::get(), $permission), 403);

        return $next($request);
    }
}
