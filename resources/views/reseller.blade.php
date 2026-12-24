<x-layout :title="__('Reseller')">
    <div class="card mb-4"><h2 class="mb-3">{{ __('Kunden') }}</h2>
        <div class="table-wrap"><table class="table">@foreach($customers as $c)<tr><td>{{ $c->name }}</td><td><form method="post" action="/reseller/customers/{{ $c->id }}" class="flex items-center gap-2">@csrf @method('PUT')
            <select class="input !py-1" name="plan_id" aria-label="{{ __('Tarif') }}"><option value="">{{ __('Standard') }}</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected($c->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
            <label class="text-xs"><input type="checkbox" name="suspended" value="1" @checked($c->suspended_at)> {{ __('Gesperrt') }}</label><button class="btn btn-sm">{{ __('Speichern') }}</button></form></td><td class="text-xs text-muted">{{ dt($c->created_at, false) }}</td></tr>@endforeach</table></div>
        {{ $customers->links() }}
        <form method="post" action="/reseller/customers" class="mt-3 grid items-end gap-2 sm:grid-cols-4">@csrf<x-field name="name" :label="__('Name')" required /><x-field name="email" type="email" :label="__('E-Mail')" required /><x-field name="plan_id" type="select" :label="__('Tarif')" :options="['' => __('Standard')] + $plans->pluck('name', 'id')->all()" /><button class="btn btn-primary mb-3">{{ __('Kunde anlegen') }}</button></form>
    </div>
    <div class="card mb-4"><h2 class="mb-2">{{ __('Kundenrechnungen') }}</h2><div class="table-wrap"><table class="table">@foreach($invoices as $i)<tr><td>{{ $i->number }}</td><td>{{ $i->organization->name }}</td><td>{{ money($i->amount, $i->currency) }}</td><td>{{ __($i->status) }}</td><td>@if($i->status === 'open')<form method="post" action="/reseller/invoices/{{ $i->id }}/paid">@csrf<button class="btn btn-sm">{{ __('Als bezahlt markieren') }}</button></form>@endif</td></tr>@endforeach</table></div></div>
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/reseller/branding" enctype="multipart/form-data" class="card">@csrf<h2 class="mb-3">{{ __('Branding') }}</h2>
            <x-field name="panel_domain" :label="__('Eigene Panel-Domain')" :value="$panelDomain" />@include('partials.brand-form')<button class="btn btn-primary">{{ __('Speichern') }}</button></form>
        <div class="space-y-4">@include('partials.plan-form', ['plan' => new \App\Models\Plan, 'action' => '/reseller/plans'])
            @foreach($plans as $p)<div class="card text-sm"><b>{{ $p->name }}</b> · {{ money($p->price_monthly, $p->currency) }} / {{ __('Monat') }} {{ $p->is_default ? '· '.__('Standard') : '' }}</div>@endforeach</div>
    </div>
</x-layout>
