<x-layout :title="__('Protokolle')">
    <x-slot:actions><a class="btn btn-sm" href="?{{ http_build_query(request()->query() + ['export' => 'csv']) }}"><i class="bx bx-download"></i> CSV</a></x-slot:actions>
    @include('admin.nav')
    <form method="get" class="mb-3 flex gap-2"><select class="input max-w-40" name="channel" aria-label="{{ __('Bereich') }}"><option value="">{{ __('Alle') }}</option>@foreach($channels as $c)<option @selected(request('channel') === $c)>{{ $c }}</option>@endforeach</select>
        <input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}"><button class="btn">{{ __('Filtern') }}</button></form>
    <div class="card overflow-x-auto !p-0"><table class="table">@foreach($logs as $l)<tr><td class="whitespace-nowrap">{{ dt($l->created_at) }}</td><td><span class="badge">{{ $l->channel }}</span></td><td>{{ $l->action }}</td><td>{{ $l->user?->email }}</td><td>{{ $l->ip }}</td><td class="max-w-md break-all text-xs text-muted">{{ $l->context ? json_encode($l->context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '' }}</td></tr>@endforeach</table></div>
    <div class="mt-2">{{ $logs->links() }}</div>
</x-layout>
