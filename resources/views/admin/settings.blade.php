<x-layout :title="__(['appearance' => 'Aussehen', 'legal' => 'Rechtstexte', 'access' => 'Zugang und Backups', 'mail' => 'E-Mail', 'services' => 'Anmeldung und Zahlung', 'server' => 'Server', 'ai' => 'KI-Assistent'][$tab])">
    <div class="max-w-3xl space-y-4">
        @if($tab === 'appearance')
            <form method="post" action="/admin/branding" enctype="multipart/form-data" class="card">@csrf<h2 class="mb-3">{{ __('White Label') }}</h2>@include('partials.brand-form')
            <x-field name="default_theme" type="select" :label="__('Standard-Theme neuer Profile')" :value="$brand['default_theme']" :options="['' => '–'] + $themes->pluck('name', 'id')->all()" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button></form>
        @elseif($tab === 'legal')
            <form method="post" action="/admin/operator" class="card">@csrf<h2 class="mb-1">{{ __('Betreiberangaben und Rechtstexte') }}</h2>
                <p class="mb-3 text-xs text-muted">{{ __('Damit werden Impressum, Datenschutz, Nutzungsbedingungen und Auftragsbearbeitungsvertrag ausgefüllt. Die Texte sind Vorlagen und ersetzen keine Rechtsberatung.') }}</p>
                @unless($legalReady)<p class="mb-3 text-sm text-amber-400"><i class="bx bx-error"></i> {{ __('Ohne Name, Adresse und E-Mail werden keine Rechtstexte angezeigt.') }}</p>@endunless
                <x-field name="name" :label="__('Name der Betreiberin')" :value="$operator['name']" required />
                <x-field name="legal_form" :label="__('Rechtsform')" :value="$operator['legal_form']" />
                <x-field name="address" type="textarea" rows="3" :label="__('Postadresse')" :value="$operator['address']" required />
                <x-field name="representative" :label="__('Vertreten durch')" :value="$operator['representative']" />
                <div class="grid gap-x-3 sm:grid-cols-2"><x-field name="email" type="email" :label="__('E-Mail')" :value="$operator['email']" required /><x-field name="phone" :label="__('Telefon')" :value="$operator['phone']" />
                <x-field name="register" :label="__('Handelsregister')" :value="$operator['register']" /><x-field name="vat" :label="__('MWST / UID')" :value="$operator['vat']" /></div>
                <x-field name="hosting" :label="__('Hosting-Anbieter und Serverstandort')" :value="$operator['hosting']" />
                <x-field name="mail_provider" :label="__('E-Mail-Dienstleister')" :value="$operator['mail_provider']" />
                <x-field name="date" :label="__('Stand der Texte')" :value="$operator['date']" placeholder="14. Dezember 2026" />
                <button class="btn btn-primary">{{ __('Speichern') }}</button>
                <p class="mt-3 text-xs">@foreach(\App\Services\Legal::DOCS as $doc => $label)<a class="mr-3 text-primary" href="/legal/{{ $doc }}" target="_blank" rel="noopener">{{ __($label) }}</a>@endforeach</p>
            </form>
        @elseif($tab === 'access')
            <form method="post" action="/admin/settings" class="card">@csrf<h2 class="mb-3">{{ __('Sicherheit und Betrieb') }}</h2>
                <x-field name="registration" type="checkbox" :label="__('Öffentliche Registrierung erlauben')" :value="$registration" />
                <x-field name="company_approval" type="select" :label="__('Freischaltung neuer Unternehmen und Vereine')" :value="$approval" :options="['verify' => __('Mit bestätigter Domain oder durch dich'), 'open' => __('Sofort öffentlich')]" />
                <x-field name="blocked_ips" type="textarea" :label="__('Gesperrte IP-Adressen (CIDR möglich)')" :value="$blocked" />
                <x-field name="admin_ips" type="textarea" :label="__('Admin-Bereich nur von diesen IPs (leer = alle)')" :value="$admins" />
                <x-field name="backup_schedule" type="select" :label="__('Automatische Backups')" :value="$schedule" :options="['off' => __('Aus'), 'daily' => __('Täglich'), 'weekly' => __('Wöchentlich')]" />
                <x-field name="backup_keep_days" type="number" :label="__('Backups aufbewahren (Tage)')" :value="$keep" />
                <button class="btn btn-primary">{{ __('Speichern') }}</button></form>
        @elseif($tab === 'mail')
            @include('partials.server-config')
            <form method="post" action="/admin/testmail" class="card">@csrf<h2 class="mb-1">{{ __('E-Mail-Versand prüfen') }}</h2>
                <p class="mb-3 text-sm text-muted">{{ __('Sendet eine Test-Nachricht an :email, mit den gespeicherten Einstellungen.', ['email' => auth()->user()->email]) }}</p>
                <button class="btn btn-primary"><i class="bx bx-send"></i> {{ __('Test-E-Mail senden') }}</button></form>
            <details class="card"><summary class="cursor-pointer">{{ __('Benachrichtigungsvorlagen') }}</summary><div class="mt-3">
            <form method="post" action="/admin/templates" >@csrf
                @foreach($templates as $t)<div class="text-xs text-muted">{{ $t->event }} ({{ $t->locale }}): {{ $t->title }}</div>@endforeach
                <x-field name="event" type="select" :label="__('Ereignis')" :options="array_map('__', config('platform.events'))" /><x-field name="locale" type="select" :label="__('Sprache')" :options="config('platform.locales')" />
                <x-field name="title" :label="__('Titel (Platzhalter wie {name})')" required /><x-field name="body" type="textarea" :label="__('Text')" required /><button class="btn">{{ __('Speichern') }}</button></form>
            </div></details>
        @else
            @if($tab === 'services')@include('partials.sso-wizard', ['sso' => $config['Single Sign-on (OpenID Connect)']])@endif
            @if($tab === 'ai')
                <p class="text-sm text-muted">{{ __('Der Assistent sucht auf Wunsch einer Person, was öffentlich über sie selbst zu finden ist, und schlägt Inhalte für ihre Seite vor. Freigeschaltet wird er pro Tarif unter «Tarife».') }}</p>
            @endif
            @include('partials.server-config')
            @if($tab === 'ai')
                <form method="post" action="/admin/ai/test" class="card">@csrf<button class="btn"><i class="bx bx-plug"></i> {{ __('Gespeicherte Einstellungen testen') }}</button></form>
            @endif
            @if($tab === 'server')
                <details class="card"><summary class="cursor-pointer">{{ __('Nur in der .env') }}</summary><div class="mt-3 space-y-3">
                    @foreach(\App\Services\ServerConfig::ENV_ONLY as $names => $reason)<div class="text-sm"><code class="break-all text-xs">{{ $names }}</code><div class="text-muted">{{ __($reason) }}</div></div>@endforeach
                </div></details>
            @endif
        @endif
    </div>
</x-layout>
