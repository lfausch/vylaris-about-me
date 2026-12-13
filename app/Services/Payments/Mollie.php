<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Mollie webhooks carry only an id; the truth is fetched from the API. */
class Mollie implements PaymentProvider
{
    public function __construct(private array $config) {}

    public function configured(): bool
    {
        return ! empty($this->config['key']);
    }

    private function api()
    {
        return Http::withToken($this->config['key'])->baseUrl('https://api.mollie.com/v2')->timeout(15);
    }

    private function money(Invoice $invoice): array
    {
        return ['currency' => $invoice->currency, 'value' => number_format($invoice->amount / 100, 2, '.', '')];
    }

    public function checkout(Invoice $invoice, string $interval, string $returnUrl): ?string
    {
        $payment = $this->api()->post('/payments', [
            'amount' => $this->money($invoice),
            'description' => $invoice->number.' '.$invoice->description,
            'redirectUrl' => $returnUrl,
            'webhookUrl' => route('payments.webhook', 'mollie'),
            'metadata' => ['invoice' => $invoice->id],
        ])->throw()->json();
        $invoice->update(['provider_ref' => $payment['id']]);

        return $payment['_links']['checkout']['href'] ?? null;
    }

    public function webhook(Request $request): ?array
    {
        $id = (string) $request->input('id');
        if (! preg_match('/^tr_\w+$/', $id)) {
            return null;
        }
        $payment = $this->api()->get("/payments/$id");
        if (! $payment->successful()) {
            return null;
        }
        $status = ! empty($payment['amountRefunded']) && (float) $payment['amountRefunded']['value'] > 0
            ? 'refunded' : ($payment['status'] === 'paid' ? 'paid' : null);

        return $status ? ['id' => "$id:$status", 'ref' => $id, 'status' => $status, 'invoice' => (int) ($payment['metadata']['invoice'] ?? 0)] : null;
    }

    public function refund(Invoice $invoice): bool
    {
        return $this->api()->post("/payments/{$invoice->provider_ref}/refunds", ['amount' => $this->money($invoice)])->successful();
    }
}
