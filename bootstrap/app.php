<?php

use App\Http\Middleware\OrgPermission;
use App\Http\Middleware\Platform;
use App\Http\Middleware\SuperAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\CompanyAddress::class);
        // Set by the light/dark toggle in the browser, so it cannot be encrypted.
        $middleware->encryptCookies(except: ['mode']);
        // Tenant context must exist before route model binding runs.
        $middleware->web(append: [Platform::class]);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, Platform::class);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\ApiTenant::class);
        $middleware->alias(['perm' => OrgPermission::class, 'super' => SuperAdmin::class]);
        $middleware->validateCsrfTokens(except: ['payments/webhook/*', 'e/*']);
        $middleware->redirectGuestsTo(fn (Request $request) => ($company = $request->attributes->get('company_address')) ? "/$company/login" : '/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            [$status, $code, $details] = match (true) {
                $e instanceof \Illuminate\Validation\ValidationException => [422, 'validation_failed', $e->errors()],
                $e instanceof \Illuminate\Auth\AuthenticationException => [401, 'unauthenticated', null],
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface => [$e->getStatusCode(), match ($e->getStatusCode()) {
                    403 => 'forbidden', 404 => 'not_found', 429 => 'rate_limited', default => 'request_failed',
                }, null],
                default => [500, 'server_error', null],
            };

            return response()->json(['error' => array_filter([
                'code' => $code,
                'message' => $status === 500 || $status === 404 ? ucfirst(str_replace('_', ' ', $code)) : $e->getMessage(),
                'details' => $details,
            ])], $status);
        });
    })->create();
