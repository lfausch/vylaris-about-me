<?php

namespace App\Services;

use App\Models\Automation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\PluginInstallation;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Jobs\DeliverWebhook;
use App\Jobs\RunAutomation;
use App\Support\Tenant;
use Illuminate\Support\Str;

/** Single fan-out point for domain events. */
class Events
{
    public function __construct(private Notifier $notifier, private Automations $automations) {}

    public function emit(Organization $organization, string $event, array $data = []): void
    {
        Tenant::run($organization, function () use ($organization, $event, $data) {
            $eventId = (string) Str::uuid();
            foreach (Webhook::where('active', true)->get() as $hook) {
                if (in_array($event, $hook->events, true)) {
                    $delivery = WebhookDelivery::create([
                        'webhook_id' => $hook->id, 'event_id' => $eventId, 'event' => $event,
                        'payload' => ['id' => $eventId, 'event' => $event, 'created_at' => now()->toIso8601String(), 'data' => $data],
                        'next_attempt_at' => now(),
                    ]);
                    DeliverWebhook::dispatch($delivery->id)->afterCommit();
                }
            }

            foreach (Automation::where('active', true)->where('trigger', $event)->get() as $automation) {
                RunAutomation::dispatch($this->automations->start($automation, $data)->id)->afterCommit();
            }

            foreach (PluginInstallation::with('plugin')->where('active', true)->get() as $installation) {
                $url = $installation->plugin->manifest['webhook'] ?? null;
                if ($url && in_array("events:$event", $installation->granted, true)) {
                    dispatch(function () use ($url, $event, $data, $installation) {
                        $body = json_encode(['event' => $event, 'data' => $data]);
                        rescue(fn () => app(SafeHttp::class)->post($url, $body, [
                            'X-Signature' => hash_hmac('sha256', $body, $installation->secret),
                        ]));
                    })->afterCommit();
                }
            }

            // Employees without rights must not receive company wide events.
            $recipients = User::whereIn('id', Membership::whereIn('organization_id', $organization->lineage())
                ->whereHas('role', fn ($q) => $q->whereNull('key')->orWhere('key', '!=', 'member'))->pluck('user_id'))->get();
            foreach ($recipients as $user) {
                $this->notifier->send($user, $event, $data);
            }
        });
    }
}
