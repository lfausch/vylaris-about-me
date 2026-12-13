<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class BillingController extends Controller
{
    public function __construct(private Billing $billing) {}

    private function plans()
    {
        $root = $this->limits()->root($this->org());

        return Plan::where('reseller_id', $root->reseller_id)->where('active', true)->orderBy('price_monthly')->get();
    }

    public function index()
    {
        $org = $this->org();

        return view('billing', [
            'plan' => $this->limits()->plan($org),
            'plans' => $this->plans(),
            'providers' => $this->billing->available(),
            'usage' => collect(['profiles', 'members', 'storage_mb', 'domains'])->mapWithKeys(fn ($k) => [$k => [$this->limits()->usage($org, $k), $this->limits()->limit($org, $k)]]),
            'subscription' => Subscription::with('plan')->where('status', 'active')->latest('id')->first(),
            'invoices' => Invoice::latest('id')->paginate(20),
        ]);
    }

    public function subscribe(Request $request)
    {
        abort_if(config('platform.mode') === 'self-hosted', 404);
        abort_unless($this->limits()->root($this->org())->id === $this->org()->id, 422, __('Der Tarif wird in der Hauptorganisation verwaltet.'));
        $data = $request->validate([
            'plan_id' => 'required|integer', 'interval' => 'required|in:month,year,once',
            'provider' => ['required', Rule::in($this->billing->available())],
        ]);
        $plan = $this->plans()->firstWhere('id', (int) $data['plan_id']) ?? abort(422);
        $price = ['month' => $plan->price_monthly, 'year' => $plan->price_yearly, 'once' => $plan->price_once][$data['interval']];
        abort_if($price === 0 && ! $plan->is_default, 422, __('Dieses Intervall wird für den Tarif nicht angeboten.'));
        try {
            $url = $this->billing->subscribe($this->org(), $plan, $data['interval'], $data['provider'], route('billing'));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['provider' => __('Der Zahlungsanbieter ist nicht erreichbar.')]);
        }
        $this->audit('subscription.requested', ['plan' => $plan->slug], 'billing');

        return $url ? redirect()->away($url) : $this->ok('Bestellung erfasst. Der Tarif wird nach Zahlungseingang aktiv.');
    }

    public function cancel(Subscription $subscription)
    {
        // Keeps running until the paid period ends.
        $subscription->update(['status' => $subscription->current_period_end?->isFuture() ? 'active' : 'cancelled']);
        if ($subscription->provider === 'stripe' && str_starts_with((string) $subscription->provider_ref, 'sub_')) {
            rescue(fn () => \Illuminate\Support\Facades\Http::withToken(config('services.stripe.secret'))->asForm()
                ->post("https://api.stripe.com/v1/subscriptions/{$subscription->provider_ref}", ['cancel_at_period_end' => 'true'])->throw());
        }
        $subscription->update(['interval' => 'custom']);
        $this->audit('subscription.cancelled', ['id' => $subscription->id], 'billing');

        return $this->ok('Gekündigt. Der Tarif läuft bis zum Periodenende.');
    }

    public function invoice(Invoice $invoice)
    {
        $pdf = new Dompdf;
        $pdf->loadHtml(view('pdf.invoice', ['invoice' => $invoice, 'brand' => app(\App\Services\Branding::class)->for($this->org()), 'customer' => $this->org()->name])->render());
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename={$invoice->number}.pdf"]);
    }

    public function webhook(Request $request, string $provider)
    {
        $gateway = $this->billing->provider($provider);
        abort_unless($gateway->configured(), 404);
        $event = $gateway->webhook($request);
        if ($event) {
            $this->billing->apply($provider, $event);
        } elseif (! in_array($provider, ['paypal', 'mollie'], true)) {
            return response()->json(['ok' => false], 400);
        }

        return response()->json(['ok' => true]);
    }
}
