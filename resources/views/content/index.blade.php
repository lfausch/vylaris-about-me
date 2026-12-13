<x-layout :title="__('Inhalte')">
    <x-slot:actions><a class="btn btn-sm" href="/site/{{ $organization->slug }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Website') }}</a><a class="btn btn-sm btn-primary" href="/content/create"><i class="bx bx-plus"></i> {{ __('Neu') }}</a></x-slot:actions>
    <form method="get" class="mb-3 flex gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}">
        <select class="input max-w-40" name="type" aria-label="{{ __('Typ') }}">@foreach(['' => 'Alle', 'page' => 'Seite', 'post' => 'Beitrag', 'landing' => 'Landingpage'] as $v => $l)<option value="{{ $v }}" @selected(request('type') === $v)>{{ __($l) }}</option>@endforeach</select>
        <button class="btn">{{ __('Filtern') }}</button></form>
    <div class="card overflow-x-auto !p-0"><table class="table"><thead><tr><th>{{ __('Titel') }}</th><th>{{ __('Typ') }}</th><th>{{ __('Status') }}</th><th>{{ __('Autor') }}</th><th>{{ __('Geändert') }}</th></tr></thead><tbody>
        @forelse($pages as $page)<tr><td><a class="text-primary" href="/content/{{ $page->id }}">{{ $page->title }}</a> <span class="text-xs text-muted">/{{ $page->slug }} ({{ $page->locale }})</span></td><td>{{ __(ucfirst($page->type)) }}</td>
            <td><span class="badge {{ $page->status === 'published' ? 'badge-on' : '' }}">{{ $page->status === 'published' && $page->publish_at?->isFuture() ? __('Geplant') : __($page->status) }}</span></td><td>{{ $page->author?->name }}</td><td>{{ dt($page->updated_at) }}</td></tr>
        @empty<tr><td colspan="5" class="text-muted">{{ __('Noch keine Inhalte.') }}</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-2">{{ $pages->links() }}</div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card"><h2 class="mb-3">{{ __('Navigation') }}</h2>
            @foreach($navigation as $item)<div class="mb-1 flex items-center gap-2 text-sm"><span class="flex-1">{{ $item->label }} <span class="text-muted">{{ $item->url }}</span></span><x-delete :action="'/content/navigation/'.$item->id" /></div>@endforeach
            <form method="post" action="/content/navigation" class="mt-3 grid grid-cols-[1fr_1fr_5rem] gap-2">@csrf
                <x-field name="label" :label="__('Bezeichnung')" required /><x-field name="url" :label="__('Adresse')" required /><x-field name="position" type="number" :label="__('Position')" value="0" />
                <button class="btn col-span-3">{{ __('Hinzufügen') }}</button></form>
        </div>
        <div class="card"><h2 class="mb-3">{{ __('Weiterleitungen') }}</h2>
            @foreach($redirects as $r)<div class="mb-1 flex items-center gap-2 text-sm"><span class="flex-1 truncate">/{{ $r->from_path }} → {{ $r->to_url }} ({{ $r->status }})</span><x-delete :action="'/content/redirects/'.$r->id" /></div>@endforeach
            <form method="post" action="/content/redirects" class="mt-3 grid grid-cols-2 gap-2">@csrf
                <x-field name="from_path" :label="__('Alter Pfad')" required /><x-field name="to_url" type="url" :label="__('Ziel')" required />
                <x-field name="status" type="select" :label="__('Art')" :options="['301' => '301', '302' => '302']" /><button class="btn self-end mb-3">{{ __('Hinzufügen') }}</button></form>
        </div>
    </div>
</x-layout>
