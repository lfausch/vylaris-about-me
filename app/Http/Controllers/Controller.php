<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\PlanLimits;
use App\Support\Tenant;

abstract class Controller
{
    protected function audit(string $action, array $context = [], string $channel = 'audit'): void
    {
        app(Audit::class)->log($channel, $action, $context);
    }

    protected function limits(): PlanLimits
    {
        return app(PlanLimits::class);
    }

    protected function org(): \App\Models\Organization
    {
        return Tenant::get() ?? abort(403);
    }

    protected function ok(string $message)
    {
        return back()->with('status', __($message));
    }
}
