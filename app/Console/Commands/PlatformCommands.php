<?php

namespace App\Console\Commands;

use App\Services\Backups;
use App\Services\Billing;
use App\Services\Licensing;
use App\Services\Moderation;
use App\Services\Monitoring;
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
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** php artisan platform {task} – everything the cron job drives. */
class PlatformCommands extends Command
{
    protected $signature = 'platform {task : tick|hourly|daily|keys}';

    protected $description = 'Scheduled platform maintenance';

    public function handle(): int
    {
        match ($this->argument('task')) {
            'tick' => $this->tick(),
            'hourly' => $this->hourly(),
            'daily' => $this->daily(),
            'keys' => $this->keys(),
        };

        return self::SUCCESS;
    }

    private function tick(): void
    {
        Cache::put('metrics.cron', now(), 3600);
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

        if ($feed = config('platform.update_feed')) {
            $release = rescue(fn () => Http::timeout(8)->get($feed, ['channel' => $settings->get('update.channel', 'stable')])->throw()->json(), null, false);
            $newer = isset($release['version']) && version_compare($release['version'], config('platform.version'), '>');
            $settings->set('update.available', $newer ? json_encode(['version' => $release['version'], 'url' => $release['url'] ?? null]) : null);
        }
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
