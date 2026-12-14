<x-layout :title="$employee->name">
    <x-slot:actions>
        @if($employee->profile && $employee->status !== 'requested')<a class="btn btn-sm" href="/company/team/{{ $employee->id }}/share"><i class="bx bx-qr"></i> {{ __('Teilen') }}</a>@endif
        @if($employee->profile && $employee->status !== 'requested')<a class="btn btn-sm" href="/profiles/{{ $employee->profile_id }}/edit"><i class="bx bx-edit"></i> {{ __('Seite im Builder öffnen') }}</a>@endif
    </x-slot:actions>
    @include('company.nav')
    <form method="post" action="/company/team/{{ $employee->id }}" class="card max-w-3xl">@csrf @method('PUT')
        <p class="mb-3 text-sm text-muted">{{ $employee->email }} @if($employee->profile)· /{{ $company->slug }}/{{ $employee->profile->slug }}@endif</p>
        @include('company.partials.person')
        <x-field name="listed" type="checkbox" :label="__('Im Verzeichnis der Firmenseite anzeigen')" :value="$employee->listed" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
</x-layout>
