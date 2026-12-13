<x-html>
<main class="page mx-auto max-w-5xl px-4 py-8">
    <nav class="mb-16 flex items-center gap-3"><x-logo /><a class="btn ml-auto" href="/login">{{ __('Anmelden') }}</a><a class="btn btn-primary" href="/register">{{ __('Registrieren') }}</a></nav>
    <section class="mb-14 text-center">
        <h1 class="!text-4xl sm:!text-6xl">{{ __('Deine digitale Präsenz.') }}<br><span class="text-primary">{{ __('An einem Ort.') }}</span></h1>
        <p class="mx-auto mt-5 max-w-xl text-muted">{{ __('Profile, Landingpages, Blog und Analytics. Gestaltet mit einem visuellen Builder, datenschutzfreundlich und ohne Cookies.') }}</p>
        <a class="btn btn-primary mt-7" href="/register">{{ __('Kostenlos starten') }} <i class="bx bx-right-arrow-alt"></i></a>
    </section>
    <section class="grid gap-4 sm:grid-cols-3">
        @foreach([['bx-layer', 'Visueller Builder', 'Raster oder freie Positionierung, Versionen und Vorschau.'], ['bx-group', 'Teams und Organisationen', 'Hierarchien, Rollen und Einladungen.'], ['bx-shield-quarter', 'Privacy first', 'Keine gespeicherten IP-Adressen, eigene Aufbewahrungsfristen.']] as [$icon, $head, $text])
            <article class="card card-hover"><i class="bx {{ $icon }} mb-2 text-3xl text-primary"></i><h2>{{ __($head) }}</h2><p class="text-sm text-muted">{{ __($text) }}</p></article>
        @endforeach
    </section>
    <p class="mt-14 text-center text-xs text-muted"><a href="/legal/imprint">{{ __('Impressum') }}</a> · <a href="/legal/privacy">{{ __('Datenschutz') }}</a> · <a href="/status">{{ __('Status') }}</a></p>
</main>
</x-html>
