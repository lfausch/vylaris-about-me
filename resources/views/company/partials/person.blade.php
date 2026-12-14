<div class="grid gap-x-3 sm:grid-cols-2">
    <x-field name="name" :label="__('Vor- und Nachname')" :value="$employee?->name" required />
    @unless($employee)<x-field name="email" type="email" :label="__('E-Mail')" required />@endunless
    <x-field name="job_title" :label="__('Funktion')" :value="$employee?->job_title" />
    <x-field name="department" :label="__('Abteilung')" :value="$employee?->department" />
    <x-field name="phone" :label="__('Telefon')" :value="$employee?->phone" />
</div>
@include('company.partials.linkchoice', ['chosen' => $employee?->link_ids ?? []])
@unless($employee)
    <x-field name="send" type="checkbox" :label="__('Einladung per E-Mail senden')" :value="true" />
    <x-field name="publish" type="checkbox" :label="__('Seite sofort veröffentlichen (sonst beim Annehmen der Einladung)')" />
@endunless
