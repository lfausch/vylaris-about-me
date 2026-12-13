@props(['title', 'wide' => false])
<x-html :title="$title">
<main class="page mx-auto flex min-h-screen {{ $wide ? 'max-w-2xl' : 'max-w-md' }} flex-col justify-center p-4">
    <a href="/" class="mb-6 self-center text-lg"><x-logo /></a>
    <div class="card !p-7"><h1 class="mb-4">{{ $title }}</h1><x-alerts />{{ $slot }}</div>
    <p class="mt-4 text-center text-xs text-muted">
        <a href="/legal/imprint">{{ __('Impressum') }}</a> · <a href="/legal/privacy">{{ __('Datenschutz') }}</a> · <a href="/legal/terms">{{ __('Nutzungsbedingungen') }}</a>
    </p>
</main>
</x-html>
