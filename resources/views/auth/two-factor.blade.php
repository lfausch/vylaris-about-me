<x-guest :title="__('Zwei-Faktor-Anmeldung')">
    <form method="post" action="/two-factor">@csrf
        <x-field name="code" :label="__('Code aus der App oder Wiederherstellungscode')" required autofocus autocomplete="one-time-code" />
        <button class="btn btn-primary w-full">{{ __('Bestätigen') }}</button>
    </form>
</x-guest>
