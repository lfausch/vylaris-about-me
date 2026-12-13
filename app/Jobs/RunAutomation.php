<?php

namespace App\Jobs;

use App\Models\AutomationRun;
use App\Services\Automations;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAutomation implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $runId) {}

    public function handle(Automations $automations): void
    {
        $run = AutomationRun::with('automation')->find($this->runId);
        if ($run && $run->automation->active) {
            Tenant::run($run->automation->organization, fn () => $automations->resume($run));
        }
    }
}
