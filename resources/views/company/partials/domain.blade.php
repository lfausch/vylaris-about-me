<form method="post" action="/company/domain" class="card">@csrf @method('PUT')
    <h2 class="mb-1">{{ __('Domain bestätigen') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Mit einer bestätigten Domain sind eure Seiten sofort öffentlich. Ohne eigene Domain prüft die Plattform-Verwaltung euren Eintrag.') }}</p>
    <x-field name="email_domain" :label="__('E-Mail-Domain der Firma')" :value="$company->email_domain" placeholder="firma.ch" />
    <x-field name="domain_auto_join" type="checkbox" :label="__('Wer sich mit einer Adresse dieser Domain registriert, erhält automatisch eine Seite')" :value="$company->domain_auto_join" />
    @include('company.partials.submit')
</form>
@if($company->domain_verified_at)
    <div class="card mt-3"><span class="badge badge-on"><i class="bx bx-check"></i> {{ __('Domain bestätigt: :domain', ['domain' => $company->email_domain]) }}</span></div>
@elseif($company->domain_token)
    <div class="card mt-3">
        <h2 class="mb-2">{{ __('DNS-Eintrag setzen') }}</h2>
        <p class="mb-2 text-sm text-muted">{{ __('Lege bei deinem Domain-Anbieter diesen TXT-Eintrag an und prüfe ihn dann.') }}</p>
        <div class="label">{{ __('Name') }}</div><code class="block break-all select-all">_vam-verify.{{ $company->email_domain }}</code>
        <div class="label mt-2">{{ __('Wert') }}</div><code class="block break-all select-all">{{ $company->domain_token }}</code>
        <form method="post" action="/company/domain/verify" class="mt-3">@csrf<button class="btn"><i class="bx bx-refresh"></i> {{ __('Jetzt prüfen') }}</button></form>
    </div>
@endif
@if(! $company->approved_at && ! $company->review_requested_at)
    <form method="post" action="/company/review" class="mt-3">@csrf<button class="btn btn-sm">{{ __('Ohne Domain: Prüfung anfragen') }}</button></form>
@endif
