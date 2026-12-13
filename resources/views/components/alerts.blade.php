<div aria-live="polite">
    @if(session('status'))<div class="toast card mb-4 !p-3 text-sm border-primary/40"><i class="bx bx-check-circle text-primary"></i> {{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="toast card mb-4 !p-3 text-sm !border-red-400/50" role="alert">
            @foreach($errors->all() as $error)<div><i class="bx bx-error-circle text-red-400"></i> {{ $error }}</div>@endforeach
        </div>
    @endif
    @if(session('secret'))
        <div class="toast card mb-4 !p-3 text-sm border-primary/60">{{ __('Nur jetzt sichtbar, bitte sofort kopieren:') }}<code class="mt-1 block break-all select-all">{{ session('secret') }}</code></div>
    @endif
    @if(session('invite_link'))
        <div class="toast card mb-4 !p-3 text-sm">{{ __('Einladungslink') }}<code class="mt-1 block break-all select-all">{{ session('invite_link') }}</code></div>
    @endif
</div>
