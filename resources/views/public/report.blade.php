<x-guest :title="__('Profil melden')">
    <p class="mb-3 text-sm text-muted">{{ $title }} · /{{ $path }}</p>
    <form method="post" action="/{{ $path }}/report">@csrf
        <x-field name="reason" type="select" :label="__('Grund')" :options="['spam' => __('Spam'), 'abuse' => __('Missbrauch oder Belästigung'), 'fraud' => __('Betrug'), 'copyright' => __('Urheberrecht'), 'privacy' => __('Datenschutz'), 'other' => __('Anderes')]" />
        <x-field name="details" type="textarea" :label="__('Beschreibung')" />
        <x-field name="reporter_email" type="email" :label="__('Deine E-Mail (freiwillig)')" />
        <button class="btn btn-primary w-full">{{ __('Melden') }}</button>
    </form>
</x-guest>
