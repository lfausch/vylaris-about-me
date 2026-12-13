<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Services\SafeHttp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public const MAX_ATTEMPTS = 5;

    public function __construct(public int $deliveryId) {}

    public function handle(SafeHttp $http): void
    {
        $delivery = WebhookDelivery::with('webhook')->find($this->deliveryId);
        if (! $delivery || $delivery->delivered_at) {
            return;
        }

        $body = json_encode($delivery->payload);
        $time = time();
        $status = null;
        $error = null;
        try {
            $response = $http->post($delivery->webhook->url, $body, [
                'X-Webhook-Id' => $delivery->event_id,
                'X-Webhook-Event' => $delivery->event,
                'X-Webhook-Timestamp' => (string) $time,
                'X-Webhook-Signature' => 'sha256='.hash_hmac('sha256', "$time.$body", $delivery->webhook->secret),
            ]);
            $status = $response->status();
            if (! $response->successful()) {
                $error = 'HTTP '.$status;
            }
        } catch (Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 500);
        }

        $attempts = $delivery->attempts + 1;
        $delivery->update([
            'attempts' => $attempts,
            'response_status' => $status,
            'error' => $error,
            'delivered_at' => $error ? null : now(),
            // exponential backoff, picked up by the scheduler
            'next_attempt_at' => $error && $attempts < self::MAX_ATTEMPTS ? now()->addMinutes(2 ** $attempts) : null,
        ]);
    }
}
