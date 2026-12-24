<x-layout :title="__('Domains')">
    <p class="mb-4 text-sm text-muted">{{ __('Eine Domain ohne Seite zeigt eure Anmeldung und Verwaltung, z. B. team.firma.ch. Mit einer Seite zeigt sie nur diese Seite. Die Domain muss zusätzlich auf dem Webserver eingetragen sein (z. B. im Nginx Proxy Manager).') }}</p>
    <form method="post" action="/domains" class="card mb-4 grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">@csrf
        <x-field name="host" :label="__('Domain oder Subdomain')" placeholder="links.example.ch" required />
        <x-field name="profile_id" type="select" :label="__('Zeigt')" :options="['' => __('Anmeldung und Verwaltung')] + $profiles->pluck('title', 'id')->all()" />
        <button class="btn btn-primary mb-3">{{ __('Hinzufügen') }}</button>
    </form>
    @foreach($domains as $domain)
        <div class="card mb-3">
            <div class="flex flex-wrap items-center gap-2"><h2>{{ $domain->host }}</h2>
                <span class="badge {{ $domain->verified_at ? 'badge-on' : '' }}">{{ $domain->verified_at ? __('Verifiziert') : __('Nicht verifiziert') }}</span>
                <span class="badge">SSL: {{ __($domain->ssl_status) }} {{ $domain->ssl_expires_at ? '· '.dt($domain->ssl_expires_at, false) : '' }}</span>
                <span class="ml-auto"><x-delete :action="'/domains/'.$domain->id" /></span>
            </div>
            <div class="table-wrap"><table class="table my-3"><tr><th>{{ __('Typ') }}</th><th>{{ __('Name') }}</th><th>{{ __('Wert') }}</th></tr>
                <tr><td>TXT</td><td class="break-all">_vam-verify.{{ $domain->host }}</td><td class="break-all select-all">{{ $domain->token }}</td></tr>
                <tr><td>CNAME</td><td>{{ $domain->host }}</td><td>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</td></tr></table></div>
            <div class="flex flex-wrap gap-2">
                <form method="post" action="/domains/{{ $domain->id }}/verify">@csrf<button class="btn btn-sm"><i class="bx bx-refresh"></i> {{ __('DNS und SSL prüfen') }}</button></form>
                <form method="post" action="/domains/{{ $domain->id }}" class="flex gap-2">@csrf @method('PUT')
                    <select name="profile_id" class="input !py-1" aria-label="{{ __('Seite') }}"><option value="">{{ __('Anmeldung und Verwaltung') }}</option>@foreach($profiles as $p)<option value="{{ $p->id }}" @selected($domain->profile_id === $p->id)>{{ $p->title }}</option>@endforeach</select>
                    <button class="btn btn-sm">{{ __('Zuordnen') }}</button></form>
            </div>
        </div>
    @endforeach
</x-layout>
