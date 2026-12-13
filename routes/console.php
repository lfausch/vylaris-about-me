<?php

use Illuminate\Support\Facades\Schedule;

// Hosts without a permanent worker drain the database queue from cron.
if (! config('platform.queue_worker') && config('queue.default') !== 'sync') {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
}
Schedule::command('platform tick')->everyMinute()->withoutOverlapping();
Schedule::command('platform hourly')->hourly()->withoutOverlapping();
Schedule::command('platform daily')->dailyAt('03:17')->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('auth:clear-resets')->daily();
