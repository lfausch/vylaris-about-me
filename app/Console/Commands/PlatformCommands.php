<?php

namespace App\Console\Commands;

use App\Services\Backups;
use App\Services\Billing;
use App\Services\Licensing;
use App\Services\Moderation;
use App\Services\Monitoring;
use App\Services\Releases;
use App\Services\Settings;
use App\Jobs\DeliverWebhook;
use App\Jobs\RunAutomation;
use App\Jobs\SendNotice;
use App\Models\AnalyticsEvent;
use App\Models\AutomationRun;
use App\Models\Domain;
use App\Models\LogEntry;
use App\Models\Notice;
use App\Models\Organization;
use App\Models\Submission;
use App\Models\WebhookDelivery;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Cache;

/** php artisan platform {task} – everything the cron job drives. */
class PlatformCommands extends Command
{
    protected $signature = 'platform {task : cron|tick|hourly|daily|keys|reset-config}';

    protected $description = 'Scheduled platform maintenance';

    public function handle(): int
    {
        match ($this->argument('task')) {
            'cron' => $this->cron(),
            'tick' => $this->tick(),
            'hourly' => $this->hourly(),
            'daily' => $this->daily(),
            'keys' => $this->keys(),
            'reset-config' => app(\App\Services\ServerConfig::class)->reset(),
        };

        return self::SUCCESS;
    }

    /** Everything that is due. Safe to call every minute or only now and then. */
    private function cron(): void
    {
        $lock = Cache::lock('platform.cron', 600);
        if (! $lock->get()) {
            return;
        }
        try {
            // Hosts without a permanent worker drain the database queue here.
            if (! config('platform.queue_worker') && config('queue.default') !== 'sync') {
                Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3]);
            }
            $this->tick();

            $settings = app(Settings::class);
            $last = fn (string $task) => Carbon::parse($settings->get("cron.$task") ?: '2000-01-01');
            if ($last('hourly')->lte(now()->subHour())) {
                $settings->set('cron.hourly', now()->toIso8601String());
                $this->hourly();
            }
            // Once a day from 03:00, or at any hour if a day was missed.
            $daily = $last('daily');
            if ((! $daily->isSameDay(now()) && now()->hour >= 3) || $daily->lte(now()->subHours(26))) {
                $settings->set('cron.daily', now()->toIso8601String());
                $this->daily();
                // Not `sanctum:prune-expired`: package commands are unknown to web requests.
                PersonalAccessToken::where('expires_at', '<', now()->subDay())->delete();
                Artisan::call('auth:clear-resets');
                // Last, because it may replace the code this process runs.
                rescue(fn () => app(Releases::class)->auto());
            }
        } finally {
            $lock->release();
        }
    }

    private function tick(): void
    {
        // Scalars only: the file and database caches do not restore objects.
        Cache::put('metrics.cron', now()->toIso8601String(), 3600);
        WebhookDelivery::whereNull('delivered_at')->where('next_attempt_at', '<=', now()->subMinute())->limit(50)->pluck('id')
            ->each(fn ($id) => DeliverWebhook::dispatch($id));
        AutomationRun::where('status', 'waiting')->where('resume_at', '<=', now())->limit(50)->pluck('id')
            ->each(fn ($id) => RunAutomation::dispatch($id));
    }

    private function hourly(): void
    {
        app(Monitoring::class)->sample();
        app(Moderation::class)->expire();
        Notice::whereIn('mail_status', ['pending', 'failed'])->where('mail_attempts', '<', 3)->where('updated_at', '<', now()->subMinutes(10))
            ->limit(100)->pluck('id')->each(fn ($id) => SendNotice::dispatch($id));
    }

    private function daily(): void
    {
        // Retention is configured per organisation.
        foreach (Organization::cursor() as $organization) {
            $cutoff = now()->subDays($organization->retention_days);
            AnalyticsEvent::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->where('created_at', '<', $cutoff)->delete();
            Submission::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->where('created_at', '<', $cutoff)->delete();
        }
        LogEntry::where('created_at', '<', now()->subDays(400))->delete();
        // Findings are only needed until somebody has looked at them; the rows count the monthly quota.
        \App\Models\AiRun::where('created_at', '<', now()->subDays(7))->update(['input' => null, 'result' => null]);
        \App\Models\AiRun::where('created_at', '<', now()->subDays(62))->delete();
        app(Billing::class)->maintain();
        app(Licensing::class)->check();
        foreach (Domain::withoutGlobalScope('tenant')->whereNotNull('verified_at')->cursor() as $domain) {
            app(\App\Services\Domains::class)->checkSsl($domain);
        }

        $settings = app(Settings::class);
        $schedule = $settings->get('backup.schedule', 'daily');
        if ($schedule === 'daily' || ($schedule === 'weekly' && now()->isMonday())) {
            app(Backups::class)->create();
        }
        app(Backups::class)->prune((int) $settings->get('backup.keep_days', 14));
    }

    private function keys(): void
    {
        foreach (['LICENSE', 'UPDATE'] as $name) {
            $pair = sodium_crypto_sign_keypair();
            $this->line("{$name}_PUBLIC_KEY=".base64_encode(sodium_crypto_sign_publickey($pair)));
            $this->line("{$name}_PRIVATE_KEY=".base64_encode(sodium_crypto_sign_secretkey($pair)));
        }
    }
}
