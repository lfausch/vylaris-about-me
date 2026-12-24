<x-layout :title="$current->isCompany() ? __('Rollen und Zugriffe') : __('Team')">
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card lg:col-span-2"><h2 class="mb-3">{{ __('Mitglieder') }}</h2>
            <div class="overflow-x-auto"><table class="table">@foreach($members as $m)<tr><td>{{ $m->user->name }}<div class="text-xs text-muted">{{ $m->user->email }}</div></td>
                <td><form method="post" action="/organization/members/{{ $m->id }}" class="flex gap-2">@csrf @method('PUT')<select class="input !py-1" name="role_id" aria-label="{{ __('Rolle') }}">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($m->role_id === $r->id)>{{ __($r->name) }}</option>@endforeach</select><button class="btn btn-sm">{{ __('Speichern') }}</button></form></td>
                <td class="text-right"><x-delete :action="'/organization/members/'.$m->id" /></td></tr>@endforeach</table></div>
            <form method="post" action="/organization/invitations" class="mt-3 grid items-end gap-2 sm:grid-cols-[1fr_14rem_auto]">@csrf
                <x-field name="email" type="email" :label="__('Per E-Mail einladen')" required />
                <x-field name="role_id" type="select" :label="__('Rolle')" :options="$roles->mapWithKeys(fn ($r) => [$r->id => __($r->name)])->reverse()->all()" />
                <button class="btn btn-primary mb-3">{{ __('Einladen') }}</button></form>
            @foreach($invitations as $i)<div class="flex items-center gap-2 text-xs"><span class="flex-1">{{ $i->email }} · {{ __($i->role->name) }} · {{ $i->accepted_at ? __('angenommen') : ($i->revoked_at ? __('widerrufen') : ($i->isPending() ? __('gültig bis :d', ['d' => dt($i->expires_at)]) : __('abgelaufen'))) }}</span>@if($i->isPending())<x-delete :action="'/organization/invitations/'.$i->id" :label="__('Widerrufen')" icon="bx-x" />@endif</div>@endforeach
        </div>
        <div class="card"><h2 class="mb-3">{{ __('Rollen') }}</h2>
            @foreach($roles as $r)<div class="mb-2 text-sm"><div class="flex items-center gap-2"><b class="flex-1">{{ __($r->name) }}</b>@if($r->organization_id === $current->id)<x-delete :action="'/organization/roles/'.$r->id" />@endif</div><div class="text-xs text-muted">{{ in_array('*', $r->permissions) ? __('Alle Rechte') : implode(', ', array_map(fn ($p) => __(config('platform.permissions')[$p] ?? $p), $r->permissions)) }}</div></div>@endforeach
            @if($advanced)<form method="post" action="/organization/roles" class="mt-3">@csrf<x-field name="name" :label="__('Neue Rolle')" required />
                <div class="mb-3 grid grid-cols-2 gap-1 text-sm">@foreach(config('platform.permissions') as $key => $label)<label><input type="checkbox" name="permissions[]" value="{{ $key }}"> {{ __($label) }}</label>@endforeach</div>
                <button class="btn">{{ __('Rolle erstellen') }}</button></form>@endif
        </div>
        <form method="post" action="/organization" class="card" data-guard>@csrf @method('PUT')
            <h2 class="mb-3">{{ __('Einstellungen') }}</h2>
            <x-field name="name" :label="__('Name')" :value="$current->name" required />
            <x-field name="retention_days" type="number" :label="__('Aufbewahrung von Analytics und Anfragen (Tage)')" :value="$current->retention_days" min="7" max="1095" />
            @unless($current->isCompany())
            <x-field name="email_domain" :label="__('Unternehmensdomain für automatischen Beitritt')" :value="$current->email_domain" placeholder="firma.ch" />
            @if($current->domain_token && ! $current->domain_verified_at)<p class="mb-2 text-xs text-muted">TXT <code>_vam-verify.{{ $current->email_domain }}</code> = <code class="select-all">{{ $current->domain_token }}</code></p>@endif
            @if($current->domain_verified_at)<p class="mb-2"><span class="badge badge-on">{{ __('Verifiziert') }}</span></p>@endif
            <x-field name="domain_auto_join" type="checkbox" :label="__('Bestätigte Adressen dieser Domain automatisch aufnehmen')" :value="$current->domain_auto_join" />
            @endunless
            <details class="mb-3"><summary class="cursor-pointer text-sm">{{ __('Externes Tracking (nur mit Einwilligung der Besucher)') }}</summary><div class="mt-2">
            <x-field name="tracking[ga4]" label="Google Analytics 4 (G-…)" :value="$tracking['ga4']" />
            <x-field name="tracking[gtm]" label="Google Tag Manager (GTM-…)" :value="$tracking['gtm']" />
            <x-field name="tracking[matomo_url]" type="url" label="Matomo URL" :value="$tracking['matomo_url']" />
            <x-field name="tracking[matomo_site]" type="number" label="Matomo Site-ID" :value="$tracking['matomo_site']" />
            </div></details>
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        @if(! $current->isCompany() && $current->domain_token && ! $current->domain_verified_at)<form method="post" action="/organization/domain/verify" class="card">@csrf<button class="btn">{{ __('Unternehmensdomain prüfen') }}</button></form>@endif
        @if($advanced && ! $current->is_personal)
        <div class="card"><h2 class="mb-3">{{ __('Unterorganisationen') }}</h2>
            @foreach($children as $child)<div class="text-sm"><i class="bx bx-subdirectory-right"></i> {{ $child->name }}</div>@endforeach
            <form method="post" action="/organizations" class="mt-3">@csrf<x-field name="name" :label="__('Neue Organisation')" required />
                <x-field name="type" type="select" :label="__('Art')" :options="['company' => __('Unternehmen'), 'club' => __('Verein')]" />
                <input type="hidden" name="sub" value="1">
                <button class="btn">{{ __('Erstellen') }}</button></form>
        </div>
        @endif
        @unless($current->is_personal)
            <form method="post" action="/organization" class="card" data-confirm="{{ __('Organisation mit allen Inhalten löschen?') }}">@csrf @method('DELETE')
                <h2 class="mb-3 text-red-400">{{ __('Organisation löschen') }}</h2><x-field name="confirm" :label="__('Zur Bestätigung den Namen eingeben')" required /><button class="btn btn-danger">{{ __('Endgültig löschen') }}</button></form>
        @endunless
    </div>
</x-layout>
