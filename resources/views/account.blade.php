<x-layout :title="__('Mein Konto')">
    @include('partials.account-tabs')
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/account" class="card" data-guard>@csrf @method('PUT')
            <h2 class="mb-3">{{ __('Persönliche Angaben') }}</h2>
            <x-field name="name" :label="__('Name')" :value="$user->name" required />
            <x-field name="email" type="email" :label="__('E-Mail')" :value="$user->email" required />
            <x-field name="locale" type="select" :label="__('Sprache')" :value="$user->locale" :options="config('platform.locales')" />
            <x-field name="timezone" type="select" :label="__('Zeitzone')" :value="$user->timezone" :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" />
            <x-field name="current_password" type="password" :label="__('Aktuelles Passwort (nur bei neuer E-Mail)')" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        <form method="post" action="/account/password" class="card">@csrf @method('PUT')
            <h2 class="mb-3">{{ __('Passwort') }}</h2>
            <x-field name="current_password" type="password" :label="__('Aktuelles Passwort')" required />
            <x-field name="password" type="password" :label="__('Neues Passwort')" required />
            <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required />
            <button class="btn btn-primary">{{ __('Ändern') }}</button>
        </form>
        <div class="card" id="mfa">
            <h2 class="mb-3">{{ __('Zwei-Faktor-Anmeldung') }}</h2>
            @if(session('recovery'))<p class="text-sm">{{ __('Wiederherstellungscodes, nur jetzt sichtbar:') }}</p><pre class="mb-3 select-all rounded-xl bg-panel2 p-3 text-sm">{{ implode("\n", session('recovery')) }}</pre>@endif
            @if($user->totp_secret)
                <p class="mb-3 text-sm"><span class="badge badge-on">{{ __('Aktiv') }}</span></p>
                <form method="post" action="/account/2fa">@csrf @method('DELETE')<x-field name="current_password" type="password" :label="__('Aktuelles Passwort')" required /><button class="btn btn-danger">{{ __('Deaktivieren') }}</button></form>
            @elseif($pending)
                <div class="mb-2 inline-block rounded-xl bg-white p-2">{!! $qr !!}</div><p class="mb-2 break-all text-xs select-all">{{ $pending }}</p>
                <form method="post" action="/account/2fa/confirm">@csrf<x-field name="code" :label="__('Code aus der App')" required inputmode="numeric" /><button class="btn btn-primary">{{ __('Aktivieren') }}</button></form>
            @else
                <form method="post" action="/account/2fa">@csrf<button class="btn">{{ __('Einrichten') }}</button></form>
            @endif
        </div>
        <div class="card" x-data="passkey('register')">
            <h2 class="mb-3">{{ __('Passkeys') }}</h2>
            @foreach($passkeys as $key)<div class="mb-1 flex items-center gap-2 text-sm"><span class="flex-1"><i class="bx bx-key"></i> {{ __('Erstellt am') }} {{ dt($key->created_at) }}</span><x-delete :action="'/account/passkeys/'.$key->id" /></div>@endforeach
            <button type="button" class="btn mt-2" x-show="supported" @click="run()" :disabled="busy"><i class="bx bx-fingerprint"></i> {{ __('Passkey hinzufügen') }}</button>
            <p class="text-sm text-muted" x-show="!supported">{{ __('Dieser Browser oder diese Verbindung unterstützt keine Passkeys (HTTPS nötig).') }}</p>
            <p class="text-sm text-red-400" x-show="error" x-text="error" role="alert"></p>
        </div>
        <div class="card">
            <h2 class="mb-3">{{ __('Sitzungen') }}</h2>
            @foreach($sessions as $s)<div class="mb-1 truncate text-xs text-muted">{{ \App\Services\Audit::anonymise($s->ip_address) }} · {{ \Illuminate\Support\Str::limit($s->user_agent, 60) }} · {{ dt(\Carbon\Carbon::createFromTimestamp($s->last_activity)) }}</div>@endforeach
            <form method="post" action="/account/sessions" class="mt-3">@csrf<x-field name="current_password" type="password" :label="__('Aktuelles Passwort')" required /><button class="btn">{{ __('Andere Sitzungen beenden') }}</button></form>
        </div>
        @php
            $personal = ($organizations ?? collect())->firstWhere('is_personal', true);
        @endphp
        <div class="card">
            <h2 class="mb-3">{{ __('Weitere Möglichkeiten') }}</h2>
            <div class="space-y-1">
                <a class="nav-link" href="/company/new"><i class="bx bx-buildings text-lg"></i>{{ __('Unternehmen oder Verein anlegen') }}</a>
                @if($personal && $organization?->id !== $personal->id)
                    <form method="post" action="/organizations/{{ $personal->id }}/switch">@csrf<input type="hidden" name="to" value="profiles"><button class="nav-link w-full cursor-pointer text-left"><i class="bx bx-user text-lg"></i>{{ __('Private Seite') }}</button></form>
                @endif
                <a class="nav-link" href="/developers"><i class="bx bx-code-alt text-lg"></i>{{ __('Entwicklerportal') }}</a>
            </div>
        </div>
        <div class="card">
            <h2 class="mb-3">{{ __('Deine Daten') }}</h2>
            <a class="btn mb-4" href="/account/export"><i class="bx bx-download"></i> {{ __('Daten exportieren (JSON)') }}</a>
            <form method="post" action="/account" data-confirm="{{ __('Konto und eigene Inhalte unwiderruflich löschen?') }}">@csrf @method('DELETE')<x-field name="current_password" type="password" :label="__('Aktuelles Passwort')" required /><button class="btn btn-danger">{{ __('Konto löschen') }}</button></form>
        </div>
    </div>
</x-layout>
