<x-guest :title="__('Installation')" wide>
    <h2 class="mb-2">1. {{ __('Systemprüfung') }}</h2>
    <ul class="mb-5 grid grid-cols-2 gap-1 text-sm">
        @foreach($checks as $check)<li><i class="bx {{ $check['ok'] ? 'bx-check text-primary' : 'bx-x text-red-400' }}"></i> {{ $check['label'] }}</li>@endforeach
    </ul>
    <form method="post" action="/install" x-data="{ db: '{{ old('db_connection', $preset['db_connection'] ?? 'mariadb') }}' }">@csrf
        <h2 class="mb-2">2. {{ __('Datenbank') }}</h2>
        @if($preset)
            <p class="mb-3 text-sm text-muted">{{ __('Die Datenbank ist durch die Umgebung vorgegeben (:db).', ['db' => $preset['db_connection']]) }}</p>
            <input type="hidden" name="db_connection" value="{{ $preset['db_connection'] }}"><input type="hidden" name="db_host" value="{{ $preset['db_host'] }}">
            <input type="hidden" name="db_database" value="{{ $preset['db_database'] }}"><input type="hidden" name="db_username" value="preset">
        @else
            <x-field name="db_connection" type="select" :label="__('Typ')" :options="['mariadb' => 'MariaDB', 'mysql' => 'MySQL', 'sqlite' => 'SQLite']" x-model="db" />
            <div x-show="db !== 'sqlite'" class="grid grid-cols-2 gap-x-3">
                <x-field name="db_host" :label="__('Host')" value="localhost" /><x-field name="db_port" :label="__('Port')" value="3306" />
                <x-field name="db_database" :label="__('Datenbankname')" /><x-field name="db_username" :label="__('Benutzer')" />
                <x-field name="db_password" type="password" :label="__('Passwort')" />
            </div>
        @endif
        <h2 class="mb-2 mt-4">3. {{ __('Grundkonfiguration und Branding') }}</h2>
        <x-field name="app_url" type="url" :label="__('Adresse der Installation')" :value="url('/')" required />
        <div class="grid grid-cols-2 gap-x-3">
            <x-field name="brand_name" :label="__('Produktname')" :value="config('platform.branding.name')" required />
            <x-field name="brand_primary" type="color" :label="__('Primärfarbe')" :value="config('platform.branding.primary')" />
        </div>
        <h2 class="mb-2 mt-4">4. {{ __('Administrator') }}</h2>
        <x-field name="name" :label="__('Name')" required />
        <x-field name="email" type="email" :label="__('E-Mail')" required />
        <x-field name="password" type="password" :label="__('Passwort (mindestens 10 Zeichen, mit Zahl)')" required />
        <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required />
        @if(config('platform.setup_token'))<x-field name="setup_token" type="password" :label="__('Setup-Token (aus der .env-Datei)')" required />@endif
        <button class="btn btn-primary w-full">{{ __('Installation abschliessen') }}</button>
    </form>
</x-guest>
