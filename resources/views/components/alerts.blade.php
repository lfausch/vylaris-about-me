<div aria-live="polite">
    @if(session('status'))
        <div data-toast="success" hidden>{{ session('status') }}</div>
        <noscript><div class="card mb-4 !p-3 text-sm border-primary/40"><i class="bx bx-check-circle text-primary"></i> {{ session('status') }}</div></noscript>
    @endif
    @if($errors->any())
        <div class="toast card mb-4 !p-3 text-sm !border-red-400/50" role="alert">
            @if($errors->count() > 1)<div class="mb-1 font-medium">{{ __(':count Angaben prüfen', ['count' => $errors->count()]) }}</div>@endif
            @foreach($errors->all() as $error)<div><i class="bx bx-error-circle text-red-400"></i> {{ $error }}</div>@endforeach
        </div>
    @endif
    @if(session('secret'))
        <div class="toast card mb-4 !p-3 text-sm border-primary/60">{{ __('Nur jetzt sichtbar, bitte sofort kopieren:') }}<code class="mt-1 block break-all select-all">{{ session('secret') }}</code></div>
    @endif
    @if(session('invite_links'))
        <div class="card mb-4 !p-3 text-sm"><b>{{ __('Einladungslinks (nur jetzt sichtbar)') }}</b>
            @foreach(session('invite_links') as [$name, $email, $link])<div class="mt-2">{{ $name }} · {{ $email }}<code class="block break-all select-all">{{ $link }}</code><x-copy class="mt-1" :text="$link" :label="__('Link kopieren')" /></div>@endforeach
        </div>
    @endif
    @if(session('invite_link'))
        <div class="toast card mb-4 !p-3 text-sm">{{ __('Einladungslink') }}<code class="mt-1 block break-all select-all">{{ session('invite_link') }}</code><x-copy class="mt-2" :text="session('invite_link')" :label="__('Link kopieren')" /></div>
    @endif
</div>
