<nav class="mb-4 flex flex-wrap gap-1" aria-label="{{ __('Plattform') }}">
    @foreach(['' => 'Monitoring', 'users' => 'Benutzer', 'organizations' => 'Organisationen', 'plans' => 'Tarife', 'billing' => 'Zahlungen', 'licenses' => 'Lizenzen', 'moderation' => 'Moderation', 'plugins' => 'Plugins', 'logs' => 'Protokolle', 'backups' => 'Backups', 'updates' => 'Updates', 'settings' => 'Einstellungen'] as $path => $label)
        <a class="btn btn-sm {{ request()->is(rtrim("admin/$path", '/')) ? 'btn-primary' : '' }}" href="/admin/{{ $path }}">{{ __($label) }}</a>
    @endforeach
</nav>
