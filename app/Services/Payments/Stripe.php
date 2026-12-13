<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Stripe implements PaymentProvider
{
    public function __construct(private array $config) {}

    public function configured(): bool
    {
        return ! empty($this->config['secret']) && ! empty($this->config['webhook_secret']);
    }

    private function api()
    {
        return Http::withToken($this->config['secret'])->asForm()->baseUrl('https://api.stripe.com/v1')->timeout(15);
    }

    public function checkout(Invoice $invoice, string $interval, string $returnUrl): ?string
    {
        $price = ['currency' => strtolower($invoice->currency), 'unit_amount' => $invoice->amount, 'product_data' => ['name' => $invoice->description]];
        $recurring = in_array($interval, ['month', 'year'], true);
        if ($recurring) {
            $price['recurring'] = ['interval' => $interval];
        }

        return $this->api()->post('/checkout/sessions', [
            'mode' => $recurring ? 'subscription' : 'payment',
            'line_items' => [['quantity' => 1, 'price_data' => $price]],
            'metadata' => ['invoice' => $invoice->id],
            'success_url' => $returnUrl,
            'cancel_url' => $returnUrl,
        ])->throw()->json('url');
    }

    public function webhook(Request $request): ?array
    {
        preg_match('/t=(\d+)/', (string) $request->header('Stripe-Signature'), $t);
        preg_match_all('/v1=([0-9a-f]+)/', (string) $request->header('Stripe-Signature'), $v);
        if (! $t || abs(time() - (int) $t[1]) > 300) {
            return null;
        }
        $expected = hash_hmac('sha256', $t[1].'.'.$request->getContent(), $this->config['webhook_secret']);
        if (! collect($v[1])->contains(fn ($sig) => hash_equals($expected, $sig))) {
            return null;
        }
        $event = $request->json()->all();
        $object = $event['data']['object'] ?? [];
        $status = match ($event['type'] ?? '') {
            'checkout.session.completed' => ($object['payment_status'] ?? '') === 'paid' ? 'paid' : null,
            'invoice.paid' => ($object['billing_reason'] ?? '') === 'subscription_cycle' ? 'renewed' : null,
            'customer.subscription.deleted' => 'cancelled',
            'charge.refunded' => 'refunded',
            default => null,
        };
        if (! $status) {
            return null;
        }
        $ref = match ($status) {
            'paid' => $object['subscription'] ?? $object['payment_intent'],
            'renewed' => $object['subscription'],
            'cancelled' => $object['id'],
            'refunded' => $object['payment_intent'],
        };

        return ['id' => $event['id'], 'ref' => (string) $ref, 'status' => $status, 'invoice' => isset($object['metadata']['invoice']) ? (int) $object['metadata']['invoice'] : null];
    }

    public function refund(Invoice $invoice): bool
    {
        // Subscriptions store the subscription id; those are refunded in the Stripe dashboard.
        if (! str_starts_with((string) $invoice->provider_ref, 'pi_')) {
            return false;
        }

        return $this->api()->post('/refunds', ['payment_intent' => $invoice->provider_ref])->successful();
    }
}
