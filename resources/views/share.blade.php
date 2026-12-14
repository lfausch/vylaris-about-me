<x-layout :title="__('Teilen')">
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-3"><i class="bx bx-qr"></i> {{ __('QR-Code') }}</h2>
            <div class="inline-block rounded-xl bg-white p-2">{!! $qrSvg !!}</div>
            <code class="mt-2 block break-all text-xs select-all">{{ $url }}</code>
            <div class="mt-3 flex flex-wrap gap-2">
                <a class="btn btn-sm" href="{{ $downloads }}?download=png"><i class="bx bx-download"></i> PNG</a>
                <a class="btn btn-sm" href="{{ $downloads }}?download=svg"><i class="bx bx-download"></i> SVG</a>
            </div>
        </div>
        <div class="card">
            <h2 class="mb-1"><i class="bx bx-id-card"></i> {{ __('Visitenkarte') }}</h2>
            <p class="mb-3 text-xs text-muted">{{ __('85 × 55 mm. Im Druckdialog «Ränder: keine» und «Hintergrundgrafiken» wählen.') }}</p>
            <div class="overflow-x-auto">@include('partials.business-card')</div>
            <a class="btn btn-sm mt-3" href="{{ $downloads }}?card=print" target="_blank" rel="noopener"><i class="bx bx-printer"></i> {{ __('Drucken oder als PDF speichern') }}</a>
        </div>
        @include('partials.signature')
    </div>
</x-layout>
