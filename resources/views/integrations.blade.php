<x-layout :title="__('Integrationen')">
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card"><h2 class="mb-3">{{ __('API-Schlüssel') }}</h2>
            @foreach($tokens as $t)<div class="mb-2 flex items-center gap-2 text-sm"><div class="flex-1">{{ $t->name }}<div class="text-xs text-muted">{{ implode(', ', $t->abilities) }} · {{ __('zuletzt') }}: {{ dt($t->last_used_at) }} · {{ $t->expires_at ? __('läuft ab').' '.dt($t->expires_at, false) : __('ohne Ablauf') }}</div></div>
                <form method="post" action="/integrations/keys/{{ $t->id }}/rotate">@csrf<button class="btn btn-sm"><i class="bx bx-refresh"></i> {{ __('Rotieren') }}</button></form><x-delete :action="'/integrations/keys/'.$t->id" /></div>@endforeach
            <form method="post" action="/integrations/keys" class="mt-3">@csrf<x-field name="name" :label="__('Name')" required /><x-field name="days" type="number" :label="__('Gültig (Tage, leer = unbegrenzt)')" />
                <div class="mb-3 grid grid-cols-2 gap-1 text-sm">@foreach($scopes as $s)<label><input type="checkbox" name="scopes[]" value="{{ $s }}"> {{ $s }}</label>@endforeach</div>
                <button class="btn btn-primary">{{ __('Schlüssel erstellen') }}</button></form>
        </div>
        <div class="card"><h2 class="mb-3">{{ __('Webhooks') }}</h2>
            @foreach($webhooks as $hook)
                <details class="mb-2 rounded-xl border border-line p-2 text-sm"><summary class="break-all">{{ $hook->url }}</summary>
                    <p class="text-xs text-muted">{{ implode(', ', $hook->events) }}</p>
                    @foreach($hook->deliveries as $d)<div class="flex items-center gap-2 text-xs"><span class="flex-1">{{ dt($d->created_at) }} · {{ $d->event }} · {{ $d->delivered_at ? 'HTTP '.$d->response_status : ($d->error ?? __('wartet')) }} · {{ $d->attempts }}x</span>
                        <form method="post" action="/integrations/webhooks/{{ $hook->id }}/deliveries/{{ $d->id }}">@csrf<button class="btn btn-sm">{{ __('Erneut') }}</button></form></div>@endforeach
                    <div class="mt-2"><x-delete :action="'/integrations/webhooks/'.$hook->id" :label="__('Löschen')" /></div></details>
            @endforeach
            <form method="post" action="/integrations/webhooks" class="mt-3">@csrf<x-field name="url" type="url" :label="__('Endpunkt (HTTPS)')" required />
                <div class="mb-3 grid grid-cols-2 gap-1 text-sm">@foreach(config('platform.events') as $k => $l)<label><input type="checkbox" name="events[]" value="{{ $k }}"> {{ __($l) }}</label>@endforeach</div>
                <button class="btn btn-primary">{{ __('Webhook anlegen') }}</button></form>
        </div>
        <div class="card lg:col-span-2"><h2 class="mb-3">{{ __('Plugin-Marktplatz') }}</h2>
            <div class="grid gap-3 md:grid-cols-2">
                @forelse($plugins as $plugin)
                    @php $installed = $installations->firstWhere('slug', $plugin->slug); @endphp
                    <div class="rounded-xl border border-line p-3 text-sm"><b>{{ $plugin->name }}</b> <span class="badge">{{ $plugin->version }}</span><p class="text-muted">{{ $plugin->manifest['description'] }}</p>
                        <p class="my-1 text-xs">{{ __('Berechtigungen') }}: {{ implode(', ', array_map(fn ($p) => __(\App\Services\PluginRegistry::PERMISSIONS[$p]), $plugin->manifest['permissions'])) ?: '–' }}</p>
                        @if(! $registry->compatible($plugin))<span class="badge">{{ __('Nicht kompatibel') }}</span>
                        @elseif(! $installed || $installed->plugin_id !== $plugin->id)<form method="post" action="/integrations/plugins/{{ $plugin->id }}">@csrf<button class="btn btn-sm btn-primary">{{ $installed ? __('Aktualisieren') : __('Installieren') }}</button></form>@endif
                        @if($installed)
                            <form method="post" action="/integrations/installations/{{ $installed->id }}" class="mt-2">@csrf @method('PUT')
                                @foreach($installed->plugin->manifest['settings'] as $setting)<x-field :name="'config['.$setting['key'].']'" :label="$setting['label'] ?? $setting['key']" :value="$installed->config[$setting['key']] ?? ''" />@endforeach
                                <x-field name="active" type="checkbox" :label="__('Aktiv')" :value="$installed->active" /><button class="btn btn-sm">{{ __('Speichern') }}</button></form>
                            <p class="text-xs text-muted">ID {{ $installed->id }}</p><x-delete :action="'/integrations/installations/'.$installed->id" :label="__('Deinstallieren')" />
                        @endif
                    </div>
                @empty<p class="text-sm text-muted">{{ __('Noch keine freigegebenen Plugins.') }}</p>@endforelse
            </div>
        </div>
        <div class="card lg:col-span-2 text-sm"><h2 class="mb-2">{{ __('Dienste verbinden') }}</h2>
            <p class="text-muted">{{ __('Slack und Discord: Schritt «chat» in den Automationen mit der Incoming-Webhook-Adresse. Zapier, Make und n8n: Webhooks oben. WordPress, GitHub und Google Workspace: REST-API mit API-Schlüssel; fertige Konnektoren gibt es noch nicht.') }}</p></div>
    </div>
</x-layout>
