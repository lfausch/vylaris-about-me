@props(['title', 'wide' => false, 'company' => null])
@php
    // Name, logo and colour of a company only once it may be seen in public.
    $shown = $company?->isLive() ? $company : null;
    $settings = $shown?->companySettings();
    $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($settings['color'] ?? '')) ? $settings['color'] : null;
@endphp
<x-html :title="$title">
<main id="main" tabindex="-1" class="page mx-auto flex min-h-screen {{ $wide ? 'max-w-2xl' : 'max-w-md' }} flex-col justify-center p-4">
    @if($shown)
        <div class="mb-6 flex flex-col items-center gap-2 text-center">
            @if($settings['logo'] !== '')<img src="{{ route('media.show', $settings['logo']) }}" alt="" class="h-16 max-w-full object-contain">@else<i class="bx bx-buildings text-5xl text-primary"></i>@endif
            <span class="text-lg font-semibold">{{ $shown->name }}</span>
        </div>
        @if($color)<style>:root { --primary: {{ $color }}; --on-primary: {{ app(\App\Services\Companies::class)->readableOn($color) }}; }</style>@endif
    @else
        <a href="/" class="mb-6 self-center text-lg"><x-logo /></a>
    @endif
    <div class="card !p-7"><h1 class="mb-4">{{ $title }}</h1><x-alerts />{{ $slot }}</div>
    <p class="mt-4 text-center text-xs text-muted">
        <a href="/legal/imprint">{{ __('Impressum') }}</a> · <a href="/legal/privacy">{{ __('Datenschutz') }}</a> · <a href="/legal/terms">{{ __('Nutzungsbedingungen') }}</a>
    </p>
</main>
</x-html>
