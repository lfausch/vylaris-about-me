<x-guest :title="__('Anmelden')" :company="$company">
    <form method="post" action="/login">@csrf
        <x-field name="email" type="email" :label="__('E-Mail')" required autocomplete="username webauthn" />
        <x-field name="password" type="password" :label="__('Passwort')" required autocomplete="current-password" />
        <x-field name="remember" type="checkbox" :label="__('Angemeldet bleiben')" />
        <button class="btn btn-primary w-full">{{ __('Anmelden') }}</button>
    </form>
    @if($passkeys)<div x-data="passkey('login')" x-show="supported" class="mt-3">
        <button type="button" class="btn w-full" @click="run()" :disabled="busy"><i class="bx bx-fingerprint"></i> {{ __('Mit Passkey anmelden') }}</button>
        <p class="mt-1 text-sm text-red-400" x-show="error" x-text="error" role="alert"></p>
    </div>@endif
    @foreach($social as $provider)<a class="btn mt-2 w-full" href="/auth/{{ $provider }}"><i class="bx bxl-{{ $provider }}"></i> {{ __('Weiter mit :provider', ['provider' => ucfirst($provider)]) }}</a>@endforeach
    @if($sso)<a class="btn mt-2 w-full" href="/auth/sso"><i class="bx bx-buildings"></i> {{ __('Weiter mit :provider', ['provider' => $sso]) }}</a>@endif
    <p class="mt-4 flex justify-between text-sm text-muted"><a href="/password/forgot">{{ __('Passwort vergessen?') }}</a>@if($registration)<a href="/register">{{ __('Konto erstellen') }}</a>@endif</p>
</x-guest>
