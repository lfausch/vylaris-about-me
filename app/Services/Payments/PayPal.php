<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Orders v2 (one payment per period). Webhooks are verified by PayPal itself. */
class PayPal implements PaymentProvider
{
    public function __construct(private array $config) {}

    public function configured(): bool
    {
        return ! empty($this->config['client_id']) && ! empty($this->config['secret']) && ! empty($this->config['webhook_id']);
    }

    private function base(): string
    {
        return ($this->config['sandbox'] ?? true) ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function api()
    {
        $token = Http::withBasicAuth($this->config['client_id'], $this->config['secret'])->asForm()
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token');

        return Http::withToken($token)->baseUrl($this->base())->timeout(15);
    }

    public function checkout(Invoice $invoice, string $interval, string $returnUrl): ?string
    {
        $order = $this->api()->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => (string) $invoice->id,
                'description' => $invoice->description,
                'amount' => ['currency_code' => $invoice->currency, 'value' => number_format($invoice->amount / 100, 2, '.', '')],
            ]],
            'application_context' => ['return_url' => $returnUrl, 'cancel_url' => $returnUrl],
        ])->throw()->json();
        $invoice->update(['provider_ref' => $order['id']]);

        return collect($order['links'])->firstWhere('rel', 'approve')['href'] ?? null;
    }

    public function webhook(Request $request): ?array
    {
        $api = $this->api();
        $verified = $api->post('/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->header('PayPal-Auth-Algo'),
            'cert_url' => $request->header('PayPal-Cert-Url'),
            'transmission_id' => $request->header('PayPal-Transmission-Id'),
            'transmission_sig' => $request->header('PayPal-Transmission-Sig'),
            'transmission_time' => $request->header('PayPal-Transmission-Time'),
            'webhook_id' => $this->config['webhook_id'],
            'webhook_event' => $request->json()->all(),
        ])->json('verification_status');
        if ($verified !== 'SUCCESS') {
            return null;
        }
        $type = $request->json('event_type');
        $resource = $request->json('resource', []);
        if ($type === 'CHECKOUT.ORDER.APPROVED') {
            $api->withBody('{}', 'application/json')->post("/v2/checkout/orders/{$resource['id']}/capture")->throw();

            return null; // PAYMENT.CAPTURE.COMPLETED follows
        }
        $status = match ($type) {
            'PAYMENT.CAPTURE.COMPLETED' => 'paid',
            'PAYMENT.CAPTURE.REFUNDED' => 'refunded',
            default => null,
        };

        return $status ? ['id' => (string) $request->json('id'), 'ref' => (string) $resource['id'], 'status' => $status, 'invoice' => (int) ($resource['custom_id'] ?? 0)] : null;
    }

    public function refund(Invoice $invoice): bool
    {
        return $this->api()->withBody('{}', 'application/json')->post("/v2/payments/captures/{$invoice->provider_ref}/refund")->successful();
    }
}
