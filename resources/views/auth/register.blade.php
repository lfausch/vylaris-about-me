<x-guest :title="__('Konto erstellen')">
    <form method="post" action="/register">@csrf
        <x-field name="name" :label="__('Name')" required autocomplete="name" />
        <x-field name="email" type="email" :label="__('E-Mail')" required autocomplete="email" />
        <x-field name="password" type="password" :label="__('Passwort (mindestens 10 Zeichen, mit Zahl)')" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required autocomplete="new-password" />
        <x-field name="consent" type="checkbox" :label="__('Ich akzeptiere Nutzungsbedingungen und Datenschutzerklärung.')" required />
        <button class="btn btn-primary w-full">{{ __('Registrieren') }}</button>
    </form>
    <p class="mt-4 text-sm text-muted"><a href="/login">{{ __('Schon registriert? Anmelden') }}</a></p>
</x-guest>
