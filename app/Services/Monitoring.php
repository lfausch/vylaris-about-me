<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\LogEntry;
use App\Models\Metric;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class Monitoring
{
    public function __construct(private Licensing $licensing, private Notifier $notifier) {}

    public function measure(): array
    {
        $start = microtime(true);
        try {
            DB::select('select 1');
            $db = true;
        } catch (Throwable) {
            $db = false;
        }
        $dbMs = round((microtime(true) - $start) * 1000, 1);
        $memory = @file_get_contents('/proc/meminfo') ?: '';
        preg_match('/MemTotal:\s+(\d+)/', $memory, $total);
        preg_match('/MemAvailable:\s+(\d+)/', $memory, $available);
        $requests = (int) Cache::get('metrics.requests', 0);
        $errors = (int) Cache::get('metrics.errors', 0);
        $time = (int) Cache::get('metrics.time', 0);
        $heartbeat = Cache::get('metrics.cron');

        return [
            'database' => $db,
            'database_ms' => $dbMs,
            'load' => function_exists('sys_getloadavg') ? round(sys_getloadavg()[0], 2) : null,
            'memory_percent' => $total ? round((1 - $available[1] / $total[1]) * 100, 1) : null,
            'disk_percent' => round((1 - disk_free_space(storage_path()) / max(1, disk_total_space(storage_path()))) * 100, 1),
            'queued_jobs' => $db ? DB::table('jobs')->count() : 0,
            'failed_jobs' => $db ? DB::table('failed_jobs')->count() : 0,
            'cron_ok' => is_string($heartbeat) && now()->diffInMinutes($heartbeat, true) < 10,
            'avg_response_ms' => $requests ? round($time / $requests) : 0,
            'error_rate' => $requests ? round($errors / $requests * 100, 2) : 0,
            'api_requests_24h' => $db ? LogEntry::where('channel', 'api')->where('created_at', '>', now()->subDay())->count() : 0,
            'mail_failed' => $db ? Notice::where('mail_status', 'failed')->count() : 0,
            'last_backup' => $db ? Backup::where('status', 'complete')->latest('id')->value('created_at')?->toDateTimeString() : null,
            'license' => config('platform.mode') === 'self-hosted' ? $this->licensing->status()['state'] : 'n/a',
        ];
    }

    /** @return string[] */
    public function alerts(array $m): array
    {
        return array_keys(array_filter([
            'database' => ! $m['database'],
            'disk' => $m['disk_percent'] > 90,
            'memory' => ($m['memory_percent'] ?? 0) > 95,
            'cron' => ! $m['cron_ok'],
            'jobs' => $m['failed_jobs'] > 0,
            'errors' => $m['error_rate'] > 5,
            'license' => in_array($m['license'], ['expired', 'revoked', 'invalid'], true),
        ]));
    }

    public function sample(): void
    {
        $values = $this->measure();
        Metric::create(['values' => $values, 'created_at' => now()]);
        Metric::where('created_at', '<', now()->subDays(30))->delete();
        foreach (['metrics.requests', 'metrics.errors', 'metrics.time'] as $key) {
            Cache::forget($key);
        }
        $alerts = $this->alerts($values);
        if ($alerts && Cache::add('metrics.alerted', true, now()->addHours(6))) {
            foreach (User::where('is_super_admin', true)->get() as $user) {
                Notice::create(['user_id' => $user->id, 'event' => 'system', 'title' => __('Systemwarnung'), 'body' => implode(', ', $alerts), 'mail_status' => 'pending']);
            }
        }
    }
}
