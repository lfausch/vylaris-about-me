<x-guest :title="__('Geschützte Seite')">
    <form method="post" action="/{{ $profile->path() }}/unlock">@csrf
        <x-field name="password" type="password" :label="__('Passwort')" required autofocus />
        <button class="btn btn-primary w-full">{{ __('Öffnen') }}</button>
    </form>
</x-guest>
