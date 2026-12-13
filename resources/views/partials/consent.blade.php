@if($tracking['ga4'] || $tracking['gtm'] || ($tracking['matomo_url'] && $tracking['matomo_site']))
<div id="consent" hidden role="dialog" aria-label="{{ __('Einwilligung') }}" class="card" style="position:fixed;left:1rem;right:1rem;bottom:1rem;max-width:34rem;margin:auto;z-index:20;background:var(--t-surface)"
    data-ga4="{{ $tracking['ga4'] }}" data-gtm="{{ $tracking['gtm'] }}" data-matomo="{{ $tracking['matomo_url'] }}" data-site="{{ $tracking['matomo_site'] }}" data-nonce="{{ csp_nonce() }}">
    <p>{{ __('Diese Seite möchte externe Statistikdienste verwenden. Sie werden erst nach deiner Zustimmung geladen.') }}</p>
    <button type="button" class="btn" data-consent="yes">{{ __('Zustimmen') }}</button>
    <button type="button" class="btn" data-consent="no">{{ __('Ablehnen') }}</button>
</div>
@endif
