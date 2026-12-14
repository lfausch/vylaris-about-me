<x-guest :title="__('Konto erstellen')" :wide="true">
    <form method="post" action="/register" x-data="{ type: @js(old('type', $type)) }">@csrf
        <fieldset class="mb-4"><legend class="label">{{ __('Was möchtest du anlegen?') }}</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach(['personal' => ['Privatperson', 'bx-user', 'Eigene Seite mit deinen Links'], 'company' => ['Unternehmen', 'bx-buildings', 'Firmenseite und Seiten für alle Mitarbeitenden'], 'club' => ['Verein', 'bx-group', 'Vereinsseite und Seiten für Mitglieder']] as $value => [$label, $icon, $text])
                    <label class="card card-hover cursor-pointer !p-3 text-center has-checked:!border-primary">
                        <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only">
                        <i class="bx {{ $icon }} text-2xl text-primary"></i><b class="block">{{ __($label) }}</b><span class="block text-xs text-muted">{{ __($text) }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div x-show="type !== 'personal'" x-cloak x-transition>@include('company.partials.identity', ['withType' => false])</div>
        <p class="label" x-show="type !== 'personal'" x-cloak>{{ __('Deine Angaben als Administrator') }}</p>
        <div class="hidden" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <x-field name="name" :label="__('Name')" required autocomplete="name" />
        <x-field name="email" type="email" :label="__('E-Mail')" required autocomplete="email" />
        <x-field name="password" type="password" :label="__('Passwort (mindestens 10 Zeichen, mit Zahl)')" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required autocomplete="new-password" />
        <x-field name="consent" type="checkbox" :label="__('Ich akzeptiere Nutzungsbedingungen und Datenschutzerklärung.')" required />
        @if(app(\App\Services\Legal::class)->version('dpa'))
            <p class="mb-3 text-xs text-muted" x-show="type !== 'personal'" x-cloak>{{ __('Für ein Unternehmen oder einen Verein akzeptierst du damit auch den Auftragsbearbeitungsvertrag.') }} <a class="text-primary" href="/legal/dpa" target="_blank" rel="noopener">{{ __('Vertrag lesen') }}</a></p>
        @endif
        <button class="btn btn-primary w-full">{{ __('Registrieren') }}</button>
    </form>
    <p class="mt-4 text-sm text-muted"><a href="/login">{{ __('Schon registriert? Anmelden') }}</a></p>
</x-guest>
