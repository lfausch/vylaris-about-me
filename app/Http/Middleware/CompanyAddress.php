<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Serves /{company}/verwaltung/… and /verwaltung/… with the routes under
 * /company/…. Runs before routing; the address in the browser stays.
 */
class CompanyAddress
{
    public function handle(Request $request, Closure $next)
    {
        if (preg_match('#^(?:([a-z0-9][a-z0-9-]*)/)?verwaltung(/.*)?$#', $request->path(), $match)) {
            $query = $request->server->get('QUERY_STRING');
            $uri = $request->getBaseUrl().'/company'.($match[2] ?? '').($query ? "?$query" : '');
            $request = $request->duplicate(server: ['REQUEST_URI' => $uri] + $request->server->all());
            $request->attributes->set('company_address', $match[1] ?? '');
            app()->instance('request', $request);
        }

        return $next($request);
    }
}
