<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Accounts;
use App\Services\Billing;
use App\Services\BrandForm;
use App\Services\PlanForm;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** A reseller only ever sees organisations carrying its own reseller_id. */
class ResellerController extends Controller
{
    private function reseller(): Organization
    {
        abort_unless($this->org()->is_reseller, 403);

        return $this->org();
    }

    private function customer(int $id): Organization
    {
        return Organization::where('reseller_id', $this->reseller()->id)->findOrFail($id);
    }

    public function index(Settings $settings)
    {
        $id = $this->reseller()->id;
        $customers = Organization::where('reseller_id', $id)->with('plan')->orderBy('name')->paginate(30);

        return view('reseller', [
            'customers' => $customers,
            'plans' => Plan::where('reseller_id', $id)->get(),
            'brand' => app(\App\Services\Branding::class)->for($this->reseller()),
            'panelDomain' => $settings->get('panel_domain', '', $id),
            'invoices' => Invoice::withoutGlobalScope('tenant')->with('organization')->whereIn('organization_id', Organization::where('reseller_id', $id)->pluck('id'))->latest('id')->limit(30)->get(),
        ]);
    }

    public function storeCustomer(Request $request, Accounts $accounts)
    {
        $reseller = $this->reseller();
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:190|unique:users', 'plan_id' => 'nullable|integer']);
        $plan = empty($data['plan_id']) ? null : Plan::where('reseller_id', $reseller->id)->findOrFail($data['plan_id']);
        DB::transaction(function () use ($accounts, $data, $reseller, $plan) {
            $user = $accounts->register(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(40)], $reseller->id);
            Organization::whereKey($user->current_organization_id)->update(['plan_id' => $plan?->id]);
        });
        rescue(fn () => Password::sendResetLink(['email' => $data['email']]));
        $this->audit('reseller.customer_created', ['email' => $data['email']]);

        return $this->ok('Kunde angelegt. Er erhält einen Link zum Setzen des Passworts.');
    }

    public function updateCustomer(Request $request, int $customer)
    {
        $organization = $this->customer($customer);
        $data = $request->validate(['plan_id' => 'nullable|integer', 'suspended' => 'nullable|boolean']);
        $plan = empty($data['plan_id']) ? null : Plan::where('reseller_id', $this->reseller()->id)->findOrFail($data['plan_id']);
        $organization->forceFill(['plan_id' => $plan?->id, 'suspended_at' => $request->boolean('suspended') ? now() : null])->save();
        $this->audit('reseller.customer_updated', ['id' => $organization->id]);

        return $this->ok('Gespeichert.');
    }

    public function markPaid(int $invoice, Billing $billing)
    {
        $invoice = Invoice::withoutGlobalScope('tenant')->whereIn('organization_id', Organization::where('reseller_id', $this->reseller()->id)->pluck('id'))->findOrFail($invoice);
        $billing->markPaid($invoice);

        return $this->ok('Als bezahlt markiert.');
    }

    public function storePlan(Request $request, PlanForm $form)
    {
        $form->save($request, null, $this->reseller()->id);

        return $this->ok('Gespeichert.');
    }

    public function branding(Request $request, BrandForm $form, Settings $settings)
    {
        $form->save($request, $this->reseller()->id);
        $domain = $request->validate(['panel_domain' => ['nullable', 'regex:/^([a-z0-9-]+\.)+[a-z]{2,}$/i']])['panel_domain'] ?? null;
        $taken = $domain && \App\Models\Setting::where('key', 'panel_domain')->where('value', $domain)->where('organization_id', '!=', $this->reseller()->id)->exists();
        if ($taken) {
            return back()->withErrors(['panel_domain' => __('Diese Domain wird bereits verwendet.')]);
        }
        $settings->set('panel_domain', $domain ? strtolower($domain) : null, $this->reseller()->id);

        return $this->ok('Gespeichert.');
    }
}
