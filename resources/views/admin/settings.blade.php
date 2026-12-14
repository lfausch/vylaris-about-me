<x-layout :title="__('Globale Einstellungen')">
    @include('admin.nav')
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/admin/branding" enctype="multipart/form-data" class="card">@csrf<h2 class="mb-3">{{ __('White Label') }}</h2>@include('partials.brand-form')
            <x-field name="default_theme" type="select" :label="__('Standard-Theme neuer Profile')" :value="$brand['default_theme']" :options="['' => '–'] + $themes->pluck('name', 'id')->all()" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button></form>
        <div class="space-y-4">
            <form method="post" action="/admin/settings" class="card">@csrf<h2 class="mb-3">{{ __('Sicherheit und Betrieb') }}</h2>
                <x-field name="registration" type="checkbox" :label="__('Öffentliche Registrierung erlauben')" :value="$registration" />
                <x-field name="company_approval" type="select" :label="__('Freischaltung neuer Unternehmen und Vereine')" :value="$approval" :options="['verify' => __('Mit bestätigter Domain oder durch dich'), 'open' => __('Sofort öffentlich')]" />
                <x-field name="blocked_ips" type="textarea" :label="__('Gesperrte IP-Adressen (CIDR möglich)')" :value="$blocked" />
                <x-field name="admin_ips" type="textarea" :label="__('Admin-Bereich nur von diesen IPs (leer = alle)')" :value="$admins" />
                <x-field name="backup_schedule" type="select" :label="__('Automatische Backups')" :value="$schedule" :options="['off' => __('Aus'), 'daily' => __('Täglich'), 'weekly' => __('Wöchentlich')]" />
                <x-field name="backup_keep_days" type="number" :label="__('Backups aufbewahren (Tage)')" :value="$keep" />
                <button class="btn btn-primary">{{ __('Speichern') }}</button></form>
            <div class="card"><h2 class="mb-2">{{ __('Angebundene Dienste (Konfiguration in .env)') }}</h2>@foreach($integrations as $name => $on)<div class="flex justify-between text-sm"><span>{{ $name }}</span><span class="badge {{ $on ? 'badge-on' : '' }}">{{ $on ? __('Konfiguriert') : __('Nicht konfiguriert') }}</span></div>@endforeach</div>
            <form method="post" action="/admin/templates" class="card">@csrf<h2 class="mb-2">{{ __('Benachrichtigungsvorlagen') }}</h2>
                @foreach($templates as $t)<div class="text-xs text-muted">{{ $t->event }} ({{ $t->locale }}): {{ $t->title }}</div>@endforeach
                <x-field name="event" type="select" :label="__('Ereignis')" :options="array_map('__', config('platform.events'))" /><x-field name="locale" type="select" :label="__('Sprache')" :options="config('platform.locales')" />
                <x-field name="title" :label="__('Titel (Platzhalter wie {name})')" required /><x-field name="body" type="textarea" :label="__('Text')" required /><button class="btn">{{ __('Speichern') }}</button></form>
        </div>
    </div>
</x-layout>
