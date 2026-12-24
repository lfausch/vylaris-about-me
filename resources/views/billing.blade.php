<x-layout :title="__('Mein Konto')">
    @include('partials.account-tabs')
    @php
        // A private person has no members, employee pages or own domains.
        $limitKeys = array_diff_key(config('platform.limits'), $organization->isCompany() ? [] : array_flip(['members', 'employees', 'domains']));
        $featureKeys = array_diff_key(config('platform.features'), $organization->isCompany() ? [] : array_flip(['organizations']));
        // Counted per person, so it does not belong into the usage of the organisation.
        $usage = collect($usage)->only(array_diff(array_keys($limitKeys), ['ai_runs']));
    @endphp
    <div class="card mb-4"><h2 class="mb-3">{{ __('Aktueller Tarif') }}: <span class="text-primary">{{ $plan?->name ?? __('Unbegrenzt') }}</span></h2>
        <div class="grid gap-3 sm:grid-cols-4">@foreach($usage as $key => [$used, $limit])@php($limitLabel = __(config('platform.limits.'.$key)))<div><div class="label">{{ __(config("platform.limits.$key")) }}</div><div class="mb-1 text-lg">{{ $used }} / {{ $limit ?? '∞' }}</div>@if($limit)<x-progress :value="$used / max(1, $limit) * 100" :label="$limitLabel" class="[&>div:first-child]:sr-only" />@endif</div>@endforeach</div>
        @if($subscription && $subscription->interval !== 'custom' && $subscription->current_period_end)<div class="mt-3 text-sm text-muted">{{ __('Verlängert sich am :d', ['d' => dt($subscription->current_period_end, false)]) }} <x-delete :action="'/billing/subscriptions/'.$subscription->id" :label="__('Kündigen')" icon="bx-x" /></div>@endif
    </div>
    @if(config('platform.mode') !== 'self-hosted')
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($plans as $p)
                <form method="post" action="/billing/subscribe" class="card card-hover {{ $plan?->id === $p->id ? 'border-primary' : '' }}">@csrf<input type="hidden" name="plan_id" value="{{ $p->id }}">
                    <h2>{{ $p->name }}</h2><div class="my-2 text-2xl font-semibold">{{ money($p->price_monthly, $p->currency) }}<span class="text-sm text-muted">/{{ __('Monat') }}</span></div>
                    <ul class="mb-3 text-sm text-muted">@foreach($limitKeys as $k => $l)@if($k !== 'ai_runs' || ($p->limits['ai_assistant'] ?? false))<li>{{ __($l) }}: {{ $p->limits[$k] ?? '∞' }}</li>@endif @endforeach @foreach($featureKeys as $k => $l) @if($p->limits[$k] ?? false)<li><i class="bx bx-check text-primary"></i> {{ __($l) }}</li>@endif @endforeach</ul>
                    @if($plan?->id !== $p->id && ($p->price_monthly || $p->price_yearly || $p->price_once))
                        <x-field name="interval" type="select" :label="__('Zahlweise')" :options="array_filter(['month' => $p->price_monthly ? __('Monatlich').' '.money($p->price_monthly, $p->currency) : null, 'year' => $p->price_yearly ? __('Jährlich').' '.money($p->price_yearly, $p->currency) : null, 'once' => $p->price_once ? __('Einmalig').' '.money($p->price_once, $p->currency) : null])" />
                        <x-field name="provider" type="select" :label="__('Zahlungsart')" :options="collect($providers)->mapWithKeys(fn ($x) => [$x => $x === 'manual' ? __('Rechnung') : ucfirst($x)])->all()" />
                        <button class="btn btn-primary w-full">{{ __('Wählen') }}</button>
                    @endif
                </form>
            @endforeach
        </div>
    @endif
    <div class="card mt-4 overflow-x-auto"><h2 class="mb-2">{{ __('Rechnungen') }}</h2><table class="table">
        @forelse($invoices as $i)<tr><td>{{ $i->number }}</td><td>{{ $i->description }}</td><td>{{ money($i->amount, $i->currency) }}</td><td><span class="badge {{ $i->status === 'paid' ? 'badge-on' : '' }}">{{ __($i->status) }}</span></td><td>{{ dt($i->created_at, false) }}</td><td><a class="btn btn-sm" href="/billing/invoices/{{ $i->id }}"><i class="bx bx-download"></i> PDF</a></td></tr>
        @empty<tr><td colspan="9"><x-empty icon="bx-receipt" :title="__('Noch keine Rechnungen')">{{ __('Rechnungen erscheinen hier, sobald eine Zahlung verbucht wurde.') }}</x-empty></td></tr>@endforelse
    </table>{{ $invoices->links() }}</div>
</x-layout>
