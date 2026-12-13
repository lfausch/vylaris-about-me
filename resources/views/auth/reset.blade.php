<x-guest :title="__('Neues Passwort')">
    <form method="post" action="/password/reset">@csrf<input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" type="email" :label="__('E-Mail')" :value="request('email')" required />
        <x-field name="password" type="password" :label="__('Neues Passwort')" required />
        <x-field name="password_confirmation" type="password" :label="__('Passwort wiederholen')" required />
        <button class="btn btn-primary w-full">{{ __('Speichern') }}</button>
    </form>
</x-guest>
