<x-layout :title="__('Unternehmen oder Verein')">
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/company" class="card">@csrf
            <h2 class="mb-1">{{ __('Neu anlegen') }}</h2>
            <p class="mb-3 text-sm text-muted">{{ __('Eigene Adresse, Seiten für alle Mitarbeitenden und gemeinsame Links. Ein Assistent führt dich durch die Einrichtung.') }}</p>
            @include('company.partials.identity')
            @if(app(\App\Services\Legal::class)->version('dpa'))
                <x-field name="dpa" type="checkbox" :label="__('Ich akzeptiere für die Organisation den Auftragsbearbeitungsvertrag.')" required />
                <p class="mb-3 text-xs"><a class="text-primary" href="/legal/dpa" target="_blank" rel="noopener">{{ __('Vertrag lesen') }}</a></p>
            @endif
            <button class="btn btn-primary">{{ __('Anlegen und einrichten') }}</button>
        </form>
        @if($companies->isNotEmpty())
            <div class="card"><h2 class="mb-3">{{ __('Deine Unternehmen und Vereine') }}</h2>
                @foreach($companies as $item)
                    <form method="post" action="/organizations/{{ $item->id }}/switch">@csrf<button class="nav-link w-full cursor-pointer text-left"><i class="bx bx-buildings"></i> {{ $item->name }}</button></form>
                @endforeach
            </div>
        @endif
    </div>
</x-layout>
