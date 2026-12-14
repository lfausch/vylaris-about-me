<x-guest :title="__(':org beitreten', ['org' => $company->name])">
    <p class="mb-4 text-sm text-muted">{{ __('Du erhältst eine persönliche Seite unter :url.', ['url' => url($company->slug).'/…']) }}</p>
    <form method="post" action="/join/{{ $code }}">@csrf
        @guest
            <div class="hidden" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
            <x-field name="name" :label="__('Vor- und Nachname')" required autocomplete="name" />
            <x-field name="email" type="email" :label="__('E-Mail')" required autocomplete="email" />
            <x-field name="password" type="password" :label="__('Passwort (mindestens 10 Zeichen, mit Zahl)')" required autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required autocomplete="new-password" />
            <x-field name="consent" type="checkbox" :label="__('Ich akzeptiere Nutzungsbedingungen und Datenschutzerklärung.')" required />
        @endguest
        <button class="btn btn-primary w-full">{{ __('Beitreten') }}</button>
    </form>
    @guest<p class="mt-4 text-sm text-muted">{{ __('Du hast schon ein Konto? Melde dich an und öffne den Link erneut.') }} <a href="/login" class="text-primary">{{ __('Anmelden') }}</a></p>@endguest
</x-guest>
