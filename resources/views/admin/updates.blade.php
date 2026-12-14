<x-layout :title="__('Updates')">
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card">
            <p class="mb-2 text-sm">{{ __('Installierte Version') }}: <b>{{ config('platform.version') }}</b></p>
            @error('package')<p class="mb-2 text-sm text-red-400" role="alert"><i class="bx bx-error"></i> {{ $message }}</p>@enderror
            @if($available)
                <p class="mb-2 text-sm">{{ __('Verfügbar') }}: <b class="text-primary">{{ $available['version'] }}</b>@if($available['url']) · <a class="text-primary" href="{{ $available['url'] }}" rel="noopener">{{ __('Auf GitHub ansehen') }}</a>@endif</p>
                <pre class="mb-3 max-h-48 overflow-auto whitespace-pre-wrap text-xs text-muted">{{ $available['notes'] }}</pre>
            @elseif($error)
                <p class="mb-3 text-sm text-red-400">{{ __('GitHub war nicht erreichbar:') }} {{ $error }}</p>
            @else
                <p class="mb-3 text-sm text-muted">{{ __('Es ist keine neuere Version veröffentlicht.') }}</p>
            @endif
            @unless($configured)<p class="mb-3 text-sm text-muted">{{ __('Diese Installation hat noch keinen Update-Schlüssel. Er ist in jedem signierten Release enthalten: die ZIP einmal von GitHub laden und darüber entpacken.') }}</p>@endunless
            <div class="flex flex-wrap gap-2">
                <form method="post" action="/admin/updates">@csrf<input type="hidden" name="action" value="check"><button class="btn"><i class="bx bx-refresh"></i> {{ __('Jetzt suchen') }}</button></form>
                @if($available && $configured)
                    <form method="post" action="/admin/updates" data-confirm="{{ __('Vor dem Update wird automatisch ein Backup erstellt. Fortfahren?') }}">@csrf<input type="hidden" name="action" value="install"><button class="btn btn-primary"><i class="bx bx-download"></i> {{ __('Jetzt installieren') }}</button></form>
                @endif
            </div>
            <p class="mt-3 text-xs text-muted">{{ __('Quelle') }}: github.com/{{ $repository }}@if($checked) · {{ __('Zuletzt geprüft') }}: {{ dt(\Carbon\Carbon::parse($checked)) }}@endif</p>
        </div>
        <form method="post" action="/admin/updates" class="card">@csrf<input type="hidden" name="action" value="settings">
            <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="auto" value="1" @checked($automatic)> {{ __('Neue Versionen automatisch installieren') }}</label>
            <p class="mb-3 text-xs text-muted">{{ __('Geprüft wird einmal täglich ab 03:00 Uhr über den Cron. Vor jedem Update wird ein Backup erstellt.') }}</p>
            <x-field name="channel" type="select" :label="__('Update-Kanal')" :value="$channel" :options="['stable' => __('Stable (Releases)'), 'beta' => __('Beta (Releases und Vorabversionen)')]" />
            <p class="mb-3 text-xs text-muted">{{ __('Stable installiert nur fertige Releases, Beta zusätzlich auch Vorabversionen.') }}</p>
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        @if($configured)
            <form method="post" action="/admin/updates" enctype="multipart/form-data" class="card" data-confirm="{{ __('Vor dem Update wird automatisch ein Backup erstellt. Fortfahren?') }}">@csrf<input type="hidden" name="action" value="upload">
                <x-field name="package" type="file" :label="__('Signiertes Release-Paket (ZIP)')" accept=".zip" />
                <button class="btn">{{ __('Hochladen und installieren') }}</button>
            </form>
        @endif
        <div class="card"><h2 class="mb-2">{{ __('Update-Historie') }}</h2>@forelse($history as $h)<div class="text-sm">{{ dt($h->created_at) }} · {{ $h->from_version }} → {{ $h->to_version }} · <span class="badge">{{ __($h->status) }}</span></div>@empty<p class="text-sm text-muted">{{ __('Noch keine Updates.') }}</p>@endforelse</div>
        <div class="card prose-lite text-sm lg:col-span-2">{!! $changelog !!}</div>
    </div>
</x-layout>
