<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Runs in process: many shared hosts disable proc_open. `php artisan platform cron` does the same.
Schedule::call(fn () => Artisan::call('platform', ['task' => 'cron']))->name('platform-cron')->everyMinute();
