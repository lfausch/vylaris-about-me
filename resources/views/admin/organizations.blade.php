<x-layout :title="__('Organisationen und Mandanten')">
    @include('admin.nav')
    <form method="get" class="mb-3 flex gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}"><button class="btn">{{ __('Suchen') }}</button></form>
    <div class="card overflow-x-auto !p-0"><table class="table">@foreach($items as $o)<tr><td>{{ $o->name }}<div class="text-xs text-muted">{{ $o->parent ? '↳ '.$o->parent->name : '' }} {{ $o->reseller ? __('Kunde von').' '.$o->reseller->name : '' }} · {{ $o->memberships_count }} {{ __('Mitglieder') }}</div></td>
        <td><form method="post" action="/admin/organizations/{{ $o->id }}" class="flex flex-wrap items-center justify-end gap-3 text-xs">@csrf @method('PUT')
            @if(! $o->reseller_id)<select class="input !w-36 !py-1" name="plan_id" aria-label="{{ __('Tarif') }}"><option value="">{{ __('Standard') }}</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected($o->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select>@else<input type="hidden" name="plan_id" value="{{ $o->plan_id }}">@endif
            @if(! $o->is_personal && ! $o->reseller_id)<label><input type="checkbox" name="is_reseller" value="1" @checked($o->is_reseller)> Reseller</label>@endif
            <label><input type="checkbox" name="suspended" value="1" @checked($o->suspended_at)> {{ __('Gesperrt') }}</label><button class="btn btn-sm">{{ __('Speichern') }}</button></form></td></tr>@endforeach</table></div>
    <div class="mt-2">{{ $items->links() }}</div>
</x-layout>
