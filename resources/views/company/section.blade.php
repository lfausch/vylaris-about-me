@php
    $steps = ['basics' => 'Angaben', 'design' => 'Design', 'links' => 'Firmen-Links', 'rules' => 'Vorgaben', 'domain' => 'Domain', 'team' => 'Personen'];
    $position = array_search($section, array_keys($steps), true);
@endphp
<x-layout :title="$wizard ? __('Einrichtungsassistent') : $company->name">
    @if($wizard)
        <ol class="mb-4 flex flex-wrap gap-2" aria-label="{{ __('Schritte') }}">
            @foreach($steps as $key => $label)
                <li><a class="btn btn-sm {{ $key === $section ? 'btn-primary' : '' }}" href="/company/setup?step={{ $key }}" @if($key === $section) aria-current="step" @endif>
                    @if($loop->index < $position)<i class="bx bx-check"></i>@else<b>{{ $loop->iteration }}</b>@endif {{ __($label) }}</a></li>
            @endforeach
        </ol>
        <div class="mb-4 h-1.5 rounded-full bg-panel2"><div class="h-1.5 rounded-full bg-primary transition-all duration-500" style="width: {{ ($position + 1) / count($steps) * 100 }}%"></div></div>
    @else
        @include('company.status', ['compact' => $section !== 'domain'])
    @endif
    <div class="max-w-3xl">
        @include('company.partials.'.$section)
        @if($wizard && $position > 0)<a class="mt-3 inline-block text-sm text-muted" href="/company/setup?step={{ array_keys($steps)[$position - 1] }}"><i class="bx bx-left-arrow-alt"></i> {{ __('Zurück') }}</a>@endif
    </div>
</x-layout>
