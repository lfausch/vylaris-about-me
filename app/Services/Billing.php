<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\WebhookReceipt;
use App\Services\Payments\Manual;
use App\Services\Payments\Mollie;
use App\Services\Payments\PaymentProvider;
use App\Services\Payments\PayPal;
use App\Services\Payments\Stripe;
use Illuminate\Support\Facades\DB;

class Billing
{
    public const PROVIDERS = ['manual' => Manual::class, 'stripe' => Stripe::class, 'paypal' => PayPal::class, 'mollie' => Mollie::class];

    public function __construct(private Events $events, private Audit $audit) {}

    public function provider(string $name): PaymentProvider
    {
        abort_unless(isset(self::PROVIDERS[$name]), 404);

        return new (self::PROVIDERS[$name])(config("services.$name", []));
    }

    /** @return string[] */
    public function available(): array
    {
        return array_values(array_filter(array_keys(self::PROVIDERS), fn ($n) => $this->provider($n)->configured()));
    }

    public function subscribe(Organization $organization, Plan $plan, string $interval, string $providerName, string $returnUrl): ?string
    {
        $amount = match ($interval) {
            'month' => $plan->price_monthly, 'year' => $plan->price_yearly, default => $plan->price_once,
        };
        [$subscription, $invoice] = DB::transaction(function () use ($organization, $plan, $interval, $providerName, $amount) {
            $subscription = Subscription::create([
                'organization_id' => $organization->id, 'plan_id' => $plan->id,
                'provider' => $providerName, 'interval' => $interval, 'status' => 'pending',
            ]);

            return [$subscription, $this->invoice($subscription, $amount)];
        });

        if ($amount === 0) {
            $this->markPaid($invoice);

            return null;
        }

        return $this->provider($providerName)->checkout($invoice, $interval, $returnUrl);
    }

    public function invoice(Subscription $subscription, int $amount): Invoice
    {
        $invoice = Invoice::create([
            'organization_id' => $subscription->organization_id, 'subscription_id' => $subscription->id,
            'number' => 'tmp-'.bin2hex(random_bytes(8)), 'amount' => $amount, 'currency' => $subscription->plan->currency,
            'description' => $subscription->plan->name.' ('.$subscription->interval.')', 'provider' => $subscription->provider,
        ]);
        $invoice->update(['number' => sprintf('INV-%s-%06d', date('Y'), $invoice->id)]);

        return $invoice;
    }

    public function markPaid(Invoice $invoice, ?string $ref = null): void
    {
        $changed = DB::transaction(function () use ($invoice, $ref) {
            $invoice = Invoice::withoutGlobalScope('tenant')->lockForUpdate()->find($invoice->id);
            if ($invoice->status !== 'open') {
                return false;
            }
            $invoice->update(['status' => 'paid', 'paid_at' => now(), 'provider_ref' => $ref ?? $invoice->provider_ref]);
            $subscription = Subscription::withoutGlobalScope('tenant')->find($invoice->subscription_id);
            if ($subscription) {
                $this->activate($subscription, $ref);
            }

            return true;
        });
        if ($changed) {
            $this->audit->log('billing', 'invoice.paid', ['invoice' => $invoice->number]);
            $this->events->emit($invoice->organization, 'payment.succeeded', ['invoice' => $invoice->number, 'amount' => number_format($invoice->amount / 100, 2)]);
        }
    }

    private function activate(Subscription $subscription, ?string $ref): void
    {
        Subscription::withoutGlobalScope('tenant')->where('organization_id', $subscription->organization_id)
            ->where('status', 'active')->where('id', '!=', $subscription->id)->update(['status' => 'replaced']);
        $subscription->update([
            'status' => 'active',
            'provider_ref' => $ref ?? $subscription->provider_ref,
            'current_period_end' => match ($subscription->interval) {
                'month' => now()->addMonth(), 'year' => now()->addYear(), default => null,
            },
        ]);
        Organization::whereKey($subscription->organization_id)->update(['plan_id' => $subscription->plan_id]);
    }

    /** Idempotent processing of a verified provider event. */
    public function apply(string $provider, array $event): void
    {
        $receipt = WebhookReceipt::firstOrCreate(['provider' => $provider, 'event_id' => $event['id']]);
        if (! $receipt->wasRecentlyCreated) {
            return;
        }
        $invoices = Invoice::withoutGlobalScope('tenant')->where('provider', $provider);
        $invoice = ($event['invoice'] ? (clone $invoices)->find($event['invoice']) : null)
            ?? (clone $invoices)->where('provider_ref', $event['ref'])->latest('id')->first();
        $subscription = Subscription::withoutGlobalScope('tenant')->where('provider', $provider)->where('provider_ref', $event['ref'])->first();

        match ($event['status']) {
            'paid' => $invoice && $this->markPaid($invoice, $event['ref']),
            'renewed' => $subscription && $this->renew($subscription),
            'cancelled' => $subscription && $this->end($subscription, 'cancelled'),
            'refunded' => $invoice && $invoice->update(['status' => 'refunded', 'refunded_at' => now()]),
            default => null,
        };
        $this->audit->log('billing', "webhook.$provider", ['status' => $event['status']]);
    }

    private function renew(Subscription $subscription): void
    {
        $subscription->setRelation('plan', Plan::find($subscription->plan_id));
        $invoice = $this->invoice($subscription, $subscription->interval === 'year' ? $subscription->plan->price_yearly : $subscription->plan->price_monthly);
        $this->markPaid($invoice, $subscription->provider_ref);
    }

    public function end(Subscription $subscription, string $status): void
    {
        $subscription->update(['status' => $status]);
        Organization::whereKey($subscription->organization_id)->where('plan_id', $subscription->plan_id)->update(['plan_id' => null]);
    }

    /** Ends lapsed subscriptions after a week of grace; bills manual renewals. */
    public function maintain(): void
    {
        $subscriptions = Subscription::withoutGlobalScope('tenant')->with('plan')->where('status', 'active')->whereNotNull('current_period_end');
        foreach ((clone $subscriptions)->where('current_period_end', '<', now()->subDays(7))->get() as $subscription) {
            $this->end($subscription, 'expired');
        }
        foreach ($subscriptions->whereIn('provider', ['manual', 'mollie', 'paypal'])->whereIn('interval', ['month', 'year'])->where('current_period_end', '<', now()->addDays(7))->get() as $subscription) {
            $open = Invoice::withoutGlobalScope('tenant')->where('subscription_id', $subscription->id)->where('status', 'open')->exists();
            if (! $open) {
                $this->invoice($subscription, $subscription->interval === 'year' ? $subscription->plan->price_yearly : $subscription->plan->price_monthly);
            }
        }
    }
}
