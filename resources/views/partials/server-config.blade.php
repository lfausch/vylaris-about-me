<form method="post" action="/admin/config/{{ $tab }}" class="space-y-3" autocomplete="off">@csrf
    @foreach($config as $group => $fields)
        @continue($group === 'Single Sign-on (OpenID Connect)')
        @php $set = collect($fields)->contains(fn ($f, $key) => $f['source'] !== null && $key !== 'PAYPAL_SANDBOX' && $key !== 'OIDC_LABEL'); @endphp
        <details class="card" @if($tab === 'ai' || $tab !== 'services' && $loop->first || $errors->hasAny(array_keys($fields))) open @endif>
            <summary class="flex cursor-pointer items-center gap-2"><b class="flex-1">{{ __($group) }}</b>@if($tab === 'services' && $group !== 'Passkeys')<span class="badge {{ $set ? 'badge-on' : '' }}">{{ $set ? __('Eingerichtet') : __('Nicht eingerichtet') }}</span>@endif</summary>
            <div class="mt-3">
                @if(isset($hints[$group]))<p class="mb-3 text-xs text-muted">{{ __($hints[$group][0]) }} <code class="select-all break-all">{{ $hints[$group][1] }}</code></p>@endif
                @foreach($fields as $key => $field)
                    @if($field['type'] === 'secret')
                        <x-field :name="$key" type="password" :label="__($field['label']).($field['source'] ? ' ('.__('gesetzt, leer lassen zum Behalten').')' : '')" autocomplete="new-password" />
                        @if($field['source'] === 'admin')<label class="-mt-2 mb-3 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="forget[]" value="{{ $key }}"> {{ __('Hier gespeicherten Wert löschen') }}</label>@endif
                    @elseif($field['options'])
                        <x-field :name="$key" type="select" :label="__($field['label'])" :value="(string) $field['value']" :options="array_map('__', $field['options'])" />
                    @else
                        <x-field :name="$key" :type="$field['type'] === 'number' ? 'number' : 'text'" :label="__($field['label'])" :value="$field['value']" autocomplete="off" />
                    @endif
                    <div class="-mt-2 mb-3 font-mono text-[11px] text-muted">{{ $key }}@if($field['source']) · {{ $field['source'] === 'admin' ? __('hier gespeichert') : __('aus der .env oder Standard') }}@endif</div>
                @endforeach
            </div>
        </details>
    @endforeach
    <div class="card">
        <input type="text" value="{{ auth()->user()->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly>
        <x-field name="current_password" type="password" :label="__('Dein Passwort zur Bestätigung')" required autocomplete="current-password" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
        <p class="mt-2 text-xs text-muted">{{ __('Gilt sofort. Ein leeres Feld übernimmt wieder den Wert aus der .env.') }}</p>
    </div>
</form>
