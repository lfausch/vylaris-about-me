<x-html>
<main class="page mx-auto max-w-5xl px-4 py-8">
    <nav class="mb-16 flex items-center gap-3"><x-logo /><a class="btn ml-auto" href="/login">{{ __('Anmelden') }}</a><a class="btn btn-primary" href="/register">{{ __('Registrieren') }}</a></nav>
    <section class="mb-14 text-center">
        <h1 class="!text-4xl sm:!text-6xl">{{ __('Deine digitale Präsenz.') }}<br><span class="text-primary">{{ __('An einem Ort.') }}</span></h1>
        <p class="mx-auto mt-5 max-w-xl text-muted">{{ __('Eine Seite mit allem, was zu dir gehört: für dich, für dein Unternehmen oder für deinen Verein. Mit QR-Code, Visitenkarte und Statistik ohne Cookies.') }}</p>
        <a class="btn btn-primary mt-7" href="/register">{{ __('Kostenlos starten') }} <i class="bx bx-right-arrow-alt"></i></a>
    </section>
    <section class="grid gap-4 sm:grid-cols-3">
        @foreach([
            ['personal', 'bx-user', 'Privatperson', 'Deine Links, Texte und Kontakte unter einer eigenen Adresse.', ['Visueller Builder', 'QR-Code und E-Mail-Signatur', 'Eigene Domain möglich']],
            ['company', 'bx-buildings', 'Unternehmen', 'Eine Firmenseite und für alle Mitarbeitenden eine persönliche Seite.', ['Einrichtung mit Assistent', 'Gemeinsame Links und Design', 'Einladen, importieren, entfernen']],
            ['club', 'bx-group', 'Verein', 'Euer Verein mit Seiten für Vorstand und Mitglieder.', ['Vereinsseite mit Verzeichnis', 'Beitrittslink für Mitglieder', 'Gemeinsame Links']],
        ] as [$type, $icon, $head, $text, $points])
            <article class="card card-hover flex flex-col">
                <i class="bx {{ $icon }} mb-2 text-3xl text-primary"></i><h2>{{ __($head) }}</h2><p class="text-sm text-muted">{{ __($text) }}</p>
                <ul class="my-3 space-y-1 text-sm">@foreach($points as $point)<li><i class="bx bx-check text-primary"></i> {{ __($point) }}</li>@endforeach</ul>
                <a class="btn mt-auto" href="/register?type={{ $type }}">{{ __('Loslegen') }}</a>
            </article>
        @endforeach
    </section>
    <p class="mt-14 text-center text-xs text-muted"><a href="/legal/imprint">{{ __('Impressum') }}</a> · <a href="/legal/privacy">{{ __('Datenschutz') }}</a> · <a href="/legal/terms">{{ __('Nutzungsbedingungen') }}</a> · <a href="/status">{{ __('Status') }}</a></p>
</main>
</x-html>
