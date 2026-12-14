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
        <div class="card lg:col-span-2" x-data="{ copied: false }">
            <h2 class="mb-1"><i class="bx bx-pen"></i> {{ __('E-Mail-Signatur') }}</h2>
            <p class="mb-3 text-xs text-muted">{{ __('Kopieren und in den Einstellungen deines Mailprogramms als Signatur einfügen.') }}</p>
            <div class="overflow-x-auto rounded-xl bg-white p-4">
                <div x-ref="signature">
                    <table cellpadding="0" cellspacing="0" style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.5;color:#111827;border-collapse:collapse"><tr>
                        @if($logo)<td style="padding:0 14px 0 0;vertical-align:top"><img src="{{ $logo }}" alt="{{ $company->name }}" height="48" style="height:48px;width:auto;max-width:none"></td>@endif
                        <td style="border-left:3px solid {{ $color }};padding:0 0 0 14px;vertical-align:top">
                            <strong style="font-size:15px">{{ $name }}</strong><br>
                            @if($jobTitle)<span style="color:#4b5563">{{ $jobTitle }}</span><br>@endif
                            @if($company){{ $company->name }}<br>@endif
                            @if($address){!! nl2br(e($address)) !!}<br>@endif
                            @if($phone){{ $phone }}<br>@endif
                            @if($email)<a href="mailto:{{ $email }}" style="color:#111827">{{ $email }}</a><br>@endif
                            @if($website)<a href="{{ $website }}" style="color:{{ $color }}">{{ preg_replace('#^https?://#', '', rtrim($website, '/')) }}</a><br>@endif
                            <a href="{{ $signatureUrl }}" style="color:{{ $color }}">{{ preg_replace('#^https?://#', '', $url) }}</a>
                        </td>
                    </tr></table>
                </div>
            </div>
            <button type="button" class="btn btn-sm mt-3" @click="copyRich($refs.signature); copied = true"><i class="bx bx-copy"></i> <span x-text="copied ? @js(__('Kopiert')) : @js(__('Signatur kopieren'))"></span></button>
        </div>
    </div>
</x-layout>
