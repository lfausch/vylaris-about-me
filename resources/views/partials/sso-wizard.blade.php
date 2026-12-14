@php
    $issuer = (string) $sso['OIDC_ISSUER']['value'];
    $provider = match (true) {
        $issuer === '' => '', str_contains($issuer, 'microsoftonline') => 'entra', str_contains($issuer, 'accounts.google.com') => 'google', default => 'other',
    };
    $providers = ['entra' => ['Microsoft Entra ID', 'bxl-microsoft', 'Microsoft'], 'google' => ['Google Workspace', 'bxl-google', 'Google'],
        'keycloak' => ['Keycloak', 'bx-key', 'Keycloak'], 'authentik' => ['authentik', 'bx-shield', 'authentik'], 'okta' => ['Okta', 'bx-circle', 'Okta'], 'other' => [__('Anderer Anbieter'), 'bx-globe', 'SSO']];
    $secretSet = $sso['OIDC_CLIENT_SECRET']['source'] !== null;
    $data = ['provider' => $provider, 'issuer' => $issuer, 'label' => (string) $sso['OIDC_LABEL']['value'], 'trust' => $sso['OIDC_TRUST_EMAIL']['value'] === '1', 'names' => array_column($providers, 2)];
    $callback = url('auth/sso/callback');
    $steps = [
        'entra' => 'Im Entra Admin Center unter «App-Registrierungen» eine neue Web-App anlegen, die Rückruf-Adresse eintragen und unter «Zertifikate & Geheimnisse» ein Geheimnis erzeugen. Mandanten-ID und Anwendungs-ID stehen auf der Übersicht.',
        'google' => 'In der Google Cloud Console unter «Anmeldedaten» eine OAuth-Client-ID für eine Webanwendung anlegen und die Rückruf-Adresse als Weiterleitungs-URI eintragen.',
        'keycloak' => 'Im Realm einen Client mit «Client authentication» anlegen und die Rückruf-Adresse als gültige Redirect-URI eintragen. Das Geheimnis steht im Reiter «Credentials».',
        'authentik' => 'Einen OAuth2/OpenID-Provider mit Anwendung anlegen und die Rückruf-Adresse als Redirect-URI eintragen.',
        'okta' => 'Eine neue App-Integration (OIDC, Web) anlegen und die Rückruf-Adresse als Sign-in redirect URI eintragen.',
        'other' => 'Beim Anbieter eine OpenID-Connect-Anwendung anlegen und die Rückruf-Adresse als Redirect-URI eintragen.',
    ];
@endphp
<form method="post" action="/admin/config/services" class="card space-y-4" autocomplete="off" x-data="sso({{ Js::from($data) }})">@csrf
    <div class="flex items-center gap-2">
        <h2 class="flex-1"><i class="bx bx-log-in-circle"></i> {{ __('Single Sign-on') }}</h2>
        <span class="badge {{ $issuer !== '' ? 'badge-on' : '' }}">{{ $issuer !== '' ? __('Eingerichtet') : __('Nicht eingerichtet') }}</span>
    </div>

    <div><span class="label">{{ __('1. Anbieter wählen') }}</span>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach($providers as $key => [$name, $icon, $label])
                <button type="button" class="btn !justify-start" :class="provider === '{{ $key }}' && 'btn-primary'" @click="choose('{{ $key }}', @js($label))"><i class="bx {{ $icon }} text-lg"></i> {{ $name }}</button>
            @endforeach
        </div>
    </div>

    <div x-show="provider" x-cloak class="space-y-4">
        <div>
            <span class="label">{{ __('2. Beim Anbieter eintragen') }}</span>
            @foreach($steps as $key => $text)<p class="mb-2 text-sm text-muted" x-show="provider === '{{ $key }}'">{{ __($text) }}</p>@endforeach
            <div class="flex items-center gap-2">
                <code class="min-w-0 flex-1 select-all break-all rounded-lg border border-line px-3 py-2 text-xs">{{ $callback }}</code>
                <button type="button" class="btn btn-sm" @click="navigator.clipboard.writeText(@js($callback)); copied = true"><i class="bx" :class="copied ? 'bx-check' : 'bx-copy'"></i> {{ __('Kopieren') }}</button>
            </div>
        </div>

        <div class="space-y-3">
            <span class="label">{{ __('3. Angaben vom Anbieter') }}</span>
            <template x-if="provider === 'entra'"><label class="block"><span class="label">{{ __('Mandanten-ID') }}</span><input class="input" x-model="parts.tenant" @input="build()" placeholder="00000000-0000-0000-0000-000000000000"></label></template>
            <template x-if="provider === 'keycloak' || provider === 'authentik'"><label class="block"><span class="label">{{ __('Adresse des Servers') }}</span><input class="input" x-model="parts.server" @input="build()" placeholder="login.firma.ch"></label></template>
            <template x-if="provider === 'keycloak'"><label class="block"><span class="label">Realm</span><input class="input" x-model="parts.realm" @input="build()"></label></template>
            <template x-if="provider === 'authentik'"><label class="block"><span class="label">{{ __('Kurzname der Anwendung') }}</span><input class="input" x-model="parts.slug" @input="build()"></label></template>
            <template x-if="provider === 'okta'"><label class="block"><span class="label">{{ __('Okta-Domain') }}</span><input class="input" x-model="parts.domain" @input="build()" placeholder="firma.okta.com"></label></template>
            <label class="block" x-show="provider === 'other' || issuer"><span class="label">{{ __('Issuer-Adresse') }}</span><input class="input" name="OIDC_ISSUER" x-model="issuer" :readonly="provider === 'google'"></label>
            <x-field name="OIDC_CLIENT_ID" :label="__('Client-ID (Anwendungs-ID)')" :value="$sso['OIDC_CLIENT_ID']['value']" autocomplete="off" />
            <x-field name="OIDC_CLIENT_SECRET" type="password" :label="__('Client-Secret').($secretSet ? ' ('.__('gesetzt, leer lassen zum Behalten').')' : '')" autocomplete="new-password" />
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="btn btn-sm" @click="test()" :disabled="!issuer || testing"><i class="bx" :class="testing ? 'bx-loader-alt bx-spin' : 'bx-plug'"></i> {{ __('Verbindung testen') }}</button>
                <span class="text-sm" x-show="result" x-cloak :class="result?.ok ? 'text-emerald-400' : 'text-red-400'" x-text="result?.message" role="status"></span>
            </div>
        </div>

        <details>
            <summary class="cursor-pointer text-sm text-muted">{{ __('Weitere Optionen') }}</summary>
            <div class="mt-3">
                <label class="mb-3 block"><span class="label">{{ __('Beschriftung des Knopfs') }}</span><input class="input" name="OIDC_LABEL" x-model="label"></label>
                <input type="hidden" name="OIDC_TRUST_EMAIL" :value="trust ? '1' : '0'">
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" x-model="trust" class="mt-1 accent-[var(--primary)]"><span>{{ __('E-Mail-Adressen des Anbieters gelten als bestätigt') }}<br><span class="text-xs text-muted">{{ __('Nötig für Microsoft Entra ID. Nur einschalten, wenn ihr das Verzeichnis selbst verwaltet: Wer dort eine Adresse vergeben kann, kann sich damit anmelden. Administratorkonten sind ausgenommen.') }}</span></span></label>
            </div>
        </details>

        <input type="text" value="{{ auth()->user()->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly>
        <x-field name="current_password" type="password" :label="__('Dein Passwort zur Bestätigung')" required autocomplete="current-password" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </div>
</form>
