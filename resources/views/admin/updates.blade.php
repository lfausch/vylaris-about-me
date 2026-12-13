<x-layout :title="__('Updates')">
    @include('admin.nav')
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/admin/updates" enctype="multipart/form-data" class="card" data-confirm="{{ __('Vor dem Update wird automatisch ein Backup erstellt. Fortfahren?') }}">@csrf
            <p class="mb-3 text-sm">{{ __('Installierte Version') }}: <b>{{ config('platform.version') }}</b>@if($available) · {{ __('Verfügbar') }}: <b class="text-primary">{{ $available['version'] }}</b>@if(! empty($available['url'])) <a class="text-primary" href="{{ $available['url'] }}" rel="noopener">{{ __('Paket herunterladen') }}</a>@endif @endif</p>
            <x-field name="channel" type="select" :label="__('Update-Kanal')" :value="$channel" :options="['stable' => 'Stable', 'beta' => 'Beta', 'staging' => 'Staging']" />
            @if($configured)<x-field name="package" type="file" :label="__('Signiertes Release-Paket (ZIP)')" accept=".zip" />@else<p class="mb-3 text-sm text-muted">{{ __('Für Updates per Upload muss UPDATE_PUBLIC_KEY in der .env gesetzt sein. Unter Docker wird stattdessen das Image neu gebaut.') }}</p>@endif
            <button class="btn btn-primary">{{ __('Speichern und installieren') }}</button>
        </form>
        <div class="card"><h2 class="mb-2">{{ __('Update-Historie') }}</h2>@forelse($history as $h)<div class="text-sm">{{ dt($h->created_at) }} · {{ $h->from_version }} → {{ $h->to_version }} · <span class="badge">{{ __($h->status) }}</span></div>@empty<p class="text-sm text-muted">{{ __('Noch keine Updates.') }}</p>@endforelse</div>
        <div class="card prose-lite text-sm lg:col-span-2">{!! $changelog !!}</div>
    </div>
</x-layout>
