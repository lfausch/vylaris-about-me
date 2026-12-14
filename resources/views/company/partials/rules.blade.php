<form method="post" action="/company/rules" class="card">@csrf @method('PUT')
    <h2 class="mb-1">{{ __('Vorgaben') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Wie viel dürfen Personen an ihrer Seite selbst ändern?') }}</p>
    @foreach(['locked' => ['Pflichtteil plus Eigenes', 'Firmen-Links und Design sind fest. Foto, Kontakt, Beschreibung und eigene Links ergänzt jede Person selbst.'],
        'strict' => ['Nur Firma', 'Personen ändern nur Foto und Kontaktdaten.'],
        'suggest' => ['Nur Vorschlag', 'Links und Design werden beim Anlegen übernommen und sind danach frei änderbar. Spätere Änderungen an den Firmen-Links gelten nur für neue Seiten.']] as $value => [$label, $text])
        <label class="mb-2 flex cursor-pointer gap-3 rounded-xl border border-line p-3 has-checked:border-primary">
            <input type="radio" name="mode" value="{{ $value }}" @checked($settings['mode'] === $value) class="mt-1 accent-[var(--primary)]">
            <span><b>{{ __($label) }}</b><span class="block text-sm text-muted">{{ __($text) }}</span></span>
        </label>
    @endforeach
    <x-field name="directory" type="checkbox" :label="__('Personen auf der Firmenseite auflisten (wer das nicht möchte, kann sich ausnehmen)')" :value="$settings['directory']" />
    @include('company.partials.submit')
</form>
