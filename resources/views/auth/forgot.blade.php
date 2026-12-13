<x-guest :title="__('Passwort zurücksetzen')">
    <form method="post" action="/password/forgot">@csrf
        <x-field name="email" type="email" :label="__('E-Mail')" required />
        <button class="btn btn-primary w-full">{{ __('Link senden') }}</button>
    </form>
</x-guest>
