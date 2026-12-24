@props(['title' => null])
@php
    // Texts the shared interface script needs; the server translates them once.
    $ui = [
        'cancel' => __('Abbrechen'), 'confirm' => __('Bestätigen'), 'confirm_title' => __('Bitte bestätigen'), 'confirm_danger_title' => __('Wirklich löschen?'),
        'delete' => __('Löschen'), 'close' => __('Schliessen'), 'to_top' => __('Nach oben'), 'online_again' => __('Die Verbindung ist wieder da.'),
        'palette_label' => __('Befehle und Seiten'), 'palette_placeholder' => __('Seite oder Aktion suchen'), 'palette_empty' => __('Nichts gefunden.'),
        'palette_recent' => __('Zuletzt besucht'), 'palette_actions' => __('Aktionen'), 'theme' => __('Hell oder dunkel'), 'logout' => __('Abmelden'),
        'shortcuts_title' => __('Tastenkürzel'), 'sc_move' => __('wählen'), 'sc_open' => __('öffnen'), 'sc_close' => __('schliessen'),
        'sc_search' => __('Suche öffnen'), 'sc_close_any' => __('Dialog oder Menü schliessen'), 'key_ctrl' => __('Strg'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-mode="{{ request()->cookie('mode') === 'light' ? 'light' : 'dark' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}{{ $brand['name'] ?? config('platform.branding.name') }}</title>
    @if(! empty($brand['favicon']))<link rel="icon" href="{{ asset('storage/'.$brand['favicon']) }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { --primary: {{ $brand['primary'] ?? '#22d3ee' }}; --secondary: {{ $brand['secondary'] ?? '#0e7490' }}; --accent: {{ $brand['accent'] ?? '#5eead4' }}; }</style>
</head>
<body class="min-h-screen antialiased font-{{ $brand['font'] ?? 'sans' }}" data-passkey-error="{{ __('Passkey-Vorgang fehlgeschlagen oder abgebrochen.') }}" data-ui="{{ json_encode($ui, JSON_UNESCAPED_UNICODE) }}">
<a href="#main" class="sr-only z-[80] rounded-xl bg-panel px-4 py-2 text-sm text-ink focus:not-sr-only focus:fixed focus:left-3 focus:top-3">{{ __('Zum Inhalt springen') }}</a>
<div id="route-bar" aria-hidden="true"></div>
<div id="offline" hidden role="status" class="fixed inset-x-0 top-0 z-[65] flex items-center justify-center gap-2 bg-amber-400 px-3 py-1.5 text-center text-sm font-medium text-black"><i class="bx bx-wifi-off" aria-hidden="true"></i> {{ __('Keine Verbindung. Eingaben gehen erst verloren, wenn du die Seite verlässt.') }}</div>
{{ $slot }}
<div id="toasts" aria-live="polite"></div>
<script nonce="{{ csp_nonce() }}">
document.querySelectorAll('[data-mode-toggle]').forEach((b) => b.addEventListener('click', () => {
    const mode = document.documentElement.dataset.mode === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.mode = mode;
    document.cookie = `mode=${mode};path=/;max-age=31536000;samesite=lax`;
}));
</script>
</body>
</html>
