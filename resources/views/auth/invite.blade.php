<x-guest :title="__('Einladung')">
    @if($employee)
        <p class="mb-4">{{ __('Hallo :name, :org hat eine persönliche Seite für dich vorbereitet.', ['name' => $employee->name, 'org' => $invitation->organization->name]) }}</p>
    @else
        <p class="mb-4">{{ __('Du wurdest zu :org als :role eingeladen.', ['org' => $invitation->organization->name, 'role' => __($invitation->role->name)]) }}</p>
    @endif
    @auth
        <form method="post" action="/invite/{{ $token }}">@csrf<button class="btn btn-primary w-full">{{ __('Einladung annehmen') }}</button></form>
    @else
        @if($exists)
            <p class="mb-3 text-sm text-muted">{{ __('Melde dich mit :email an.', ['email' => $invitation->email]) }}</p>
            <a class="btn btn-primary w-full" href="/login">{{ __('Anmelden') }}</a>
        @else
            <p class="mb-3 text-sm text-muted">{{ __('Wähle ein Passwort für :email.', ['email' => $invitation->email]) }}</p>
            <form method="post" action="/invite/{{ $token }}/register">@csrf
                <x-field name="name" :label="__('Name')" :value="$employee?->name" required autocomplete="name" />
                <x-field name="password" type="password" :label="__('Passwort (mindestens 10 Zeichen, mit Zahl)')" required autocomplete="new-password" />
                <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required autocomplete="new-password" />
                <x-field name="consent" type="checkbox" :label="__('Ich akzeptiere Nutzungsbedingungen und Datenschutzerklärung.')" required />
                <button class="btn btn-primary w-full">{{ __('Konto erstellen und annehmen') }}</button>
            </form>
        @endif
    @endauth
</x-guest>
