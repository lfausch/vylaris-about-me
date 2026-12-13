@props(['title' => null])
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
<body class="min-h-screen antialiased font-{{ $brand['font'] ?? 'sans' }}" data-passkey-error="{{ __('Passkey-Vorgang fehlgeschlagen oder abgebrochen.') }}">
{{ $slot }}
<script nonce="{{ csp_nonce() }}">
document.querySelectorAll('[data-mode-toggle]').forEach((b) => b.addEventListener('click', () => {
    const mode = document.documentElement.dataset.mode === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.mode = mode;
    document.cookie = `mode=${mode};path=/;max-age=31536000;samesite=lax`;
}));
</script>
</body>
</html>
