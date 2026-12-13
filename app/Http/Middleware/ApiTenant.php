<?php

namespace App\Http\Middleware;

use App\Services\Access;
use App\Services\Audit;
use App\Services\PlanLimits;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Binds the tenant of the API key and re-checks its owner's rights. */
class ApiTenant
{
    public function __construct(private Access $access, private PlanLimits $limits, private Audit $audit) {}

    public function handle(Request $request, Closure $next, ?string $ability = null, ?string $permission = null)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        $organization = \App\Models\Organization::find($token->organization_id ?? 0);
        abort_unless($organization && ! $organization->suspended_at && ! $user->suspended_at, 403, 'Key is not usable');
        abort_unless($this->limits->has($organization, 'api'), 403, 'API access is not part of this plan');
        Tenant::set($organization);
        if ($ability) {
            abort_unless($token->can($ability), 403, "Missing scope $ability");
        }
        if ($permission) {
            abort_unless($this->access->allows($user, $organization, $permission), 403, 'Insufficient permission');
        }
        $response = $next($request);
        $this->audit->log('api', $request->method().' '.$request->path(), ['status' => $response->getStatusCode()]);

        return $response;
    }
}
