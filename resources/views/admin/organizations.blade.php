<x-layout :title="__('Organisationen und Mandanten')">
    @include('admin.nav')
    <form method="get" class="mb-3 flex flex-wrap gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}">
        <select class="input !w-56" name="filter" aria-label="{{ __('Filter') }}"><option value="">{{ __('Alle') }}</option><option value="waiting" @selected(request('filter') === 'waiting')>{{ __('Wartet auf Freigabe') }} ({{ $waiting }})</option><option value="reported" @selected(request('filter') === 'reported')>{{ __('Gemeldet') }}</option></select>
        <button class="btn">{{ __('Suchen') }}</button></form>
    <div class="space-y-3">
        @foreach($items as $o)
            <div class="card !p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <b>{{ $o->name }}</b><span class="badge">{{ __(config("platform.account_types.$o->type")) }}</span>
                    @if($o->isCompany())
                        <a class="text-sm text-primary" href="/{{ $o->slug }}" target="_blank" rel="noopener">/{{ $o->slug }}</a>
                        <span class="badge {{ $o->approved_at ? 'badge-on' : '!border-amber-400 !text-amber-400' }}">{{ $o->approved_at ? __('Öffentlich') : ($o->rejected_at ? __('Abgelehnt') : ($o->review_requested_at ? __('Prüfung angefragt') : __('Nicht freigeschaltet'))) }}</span>
                        @if($o->domain_verified_at)<span class="badge badge-on">{{ $o->email_domain }}</span>@endif
                    @endif
                    <span class="text-xs text-muted">{{ $o->parent ? '↳ '.$o->parent->name : '' }} {{ $o->reseller ? __('Kunde von').' '.$o->reseller->name : '' }} · {{ $o->memberships_count }} {{ __('Mitglieder') }}@if($o->isCompany()) · {{ $o->employees_count }} {{ __('Personenseiten') }}@endif</span>
                    @if($o->isCompany())
                        <span class="ml-auto flex gap-2">
                            @unless($o->approved_at)<form method="post" action="/admin/organizations/{{ $o->id }}/review">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-primary">{{ __('Freischalten') }}</button></form>@endunless
                            @unless($o->rejected_at)<form method="post" action="/admin/organizations/{{ $o->id }}/review">@csrf<input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-danger">{{ $o->approved_at ? __('Freischaltung entziehen') : __('Ablehnen') }}</button></form>@endunless
                        </span>
                    @endif
                </div>
                @if($o->reported_at)<p class="mt-2 text-sm text-amber-400"><i class="bx bx-flag"></i> {{ dt($o->reported_at) }}: {{ $o->report_note }}</p>@endif
                <form method="post" action="/admin/organizations/{{ $o->id }}" class="mt-3 flex flex-wrap items-center gap-3 text-xs">@csrf @method('PUT')
                    @if(! $o->reseller_id)<select class="input !w-36 !py-1" name="plan_id" aria-label="{{ __('Tarif') }}"><option value="">{{ __('Standard') }}</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected($o->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select>@else<input type="hidden" name="plan_id" value="{{ $o->plan_id }}">@endif
                    @if($o->isCompany())<label class="flex items-center gap-1">{{ __('Personen-Limit') }} <input class="input !w-24 !py-1" type="number" min="0" name="employee_limit" value="{{ $o->employee_limit }}" placeholder="{{ __('Tarif') }}"></label>@endif
                    @if(! $o->is_personal && ! $o->reseller_id)<label><input type="checkbox" name="is_reseller" value="1" @checked($o->is_reseller)> Reseller</label>@endif
                    <label><input type="checkbox" name="suspended" value="1" @checked($o->suspended_at)> {{ __('Gesperrt') }}</label>
                    @if($o->reported_at)<label><input type="checkbox" name="report_done" value="1"> {{ __('Meldung erledigt') }}</label>@endif
                    <button class="btn btn-sm">{{ __('Speichern') }}</button></form>
            </div>
        @endforeach
    </div>
    <div class="mt-2">{{ $items->links() }}</div>
</x-layout>
