<x-layout :title="$company->name">
    <x-slot:actions>
        <a class="btn btn-sm" href="/{{ $company->slug }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Firmenseite') }}</a>
        <a class="btn btn-sm btn-primary" href="/company/team"><i class="bx bx-user-plus"></i> {{ __('Person hinzufügen') }}</a>
    </x-slot:actions>
    @include('company.status', ['compact' => ! $settings['setup_done']])
    @php $next = collect($checklist)->first(fn ($c) => ! $c[2] && $c[0] !== 'domain'); @endphp
    @if($next && ! $settings['setup_done'])
        <div class="card mb-4 flex flex-wrap items-center gap-3 !border-primary/50">
            <i class="bx bx-navigation text-3xl text-primary"></i>
            <div class="min-w-0 flex-1"><h2>{{ __('Nächster Schritt: :step', ['step' => __($next[1])]) }}</h2><p class="text-sm text-muted">{{ __('Der Assistent führt dich in wenigen Minuten durch die Einrichtung.') }}</p></div>
            <a class="btn btn-primary" href="/company/setup?step={{ $next[0] }}">{{ __('Weiter einrichten') }} <i class="bx bx-right-arrow-alt"></i></a>
        </div>
    @endif
    @if($active + $invited + $requested > 0)<div class="mb-4 grid gap-4 sm:grid-cols-4">
        <div class="card card-hover"><div class="label">{{ __('Aktiv') }}</div><div class="text-3xl font-semibold">{{ $active }}</div></div>
        <div class="card card-hover"><div class="label">{{ __('Eingeladen') }}</div><div class="text-3xl font-semibold">{{ $invited }}</div></div>
        <a class="card card-hover" href="/company/team"><div class="label">{{ __('Offene Anfragen') }}</div><div class="text-3xl font-semibold {{ $requested ? 'text-primary' : '' }}">{{ $requested }}</div></a>
        <a class="card card-hover" href="/company/billing"><div class="label">{{ __('Plätze belegt') }}</div><div class="text-3xl font-semibold">{{ $seats[0] }}<span class="text-base text-muted"> / {{ $seats[1] ?? '∞' }}</span></div></a>
    </div>@endif
    <div class="grid gap-4 lg:grid-cols-2">
        @if(collect($checklist)->contains(fn ($c) => ! $c[2]))<div class="card"><h2 class="mb-3">{{ __('Einrichtung') }}</h2>
            @foreach($checklist as [$step, $label, $done])
                <a class="nav-link" href="/company/setup?step={{ $step }}"><i class="bx {{ $done ? 'bxs-check-circle text-primary' : 'bx-circle' }} text-lg"></i> {{ __($label) }}</a>
            @endforeach
        </div>@endif
        <div class="card" x-data="{ copied: false }"><h2 class="mb-3">{{ __('Adressen') }}</h2>
            <div class="label">{{ __('Firmenseite') }}</div><code class="block break-all select-all">{{ url($company->slug) }}</code>
            <div class="label mt-3">{{ __('Persönliche Seiten') }}</div><code class="block break-all">{{ url($company->slug) }}/{{ __('vorname-name') }}</code>
            <button type="button" class="btn btn-sm mt-3" @click="navigator.clipboard.writeText(@js(url($company->slug))); copied = true"><i class="bx bx-copy"></i> <span x-text="copied ? @js(__('Kopiert')) : @js(__('Adresse kopieren'))"></span></button>
        </div>
    </div>
    <div class="card mt-4" x-data="{ copied: false }">
        <h2 class="mb-1">{{ __('Anmeldung für euer Team') }}</h2>
        <p class="mb-3 text-sm text-muted">{{ __('Diesen Link geben Mitarbeitende im Browser ein. Er zeigt euer Logo und führt nach der Anmeldung direkt zu euch.') }}</p>
        @php $domains = \App\Models\Domain::whereNotNull('verified_at')->whereNull('profile_id')->pluck('host'); $login = $domains->isEmpty() ? url($company->slug.'/login') : 'https://'.$domains->first().'/login'; @endphp
        <code class="block break-all select-all">{{ $login }}</code>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm" @click="navigator.clipboard.writeText(@js($login)); copied = true"><i class="bx bx-copy"></i> <span x-text="copied ? @js(__('Kopiert')) : @js(__('Adresse kopieren'))"></span></button>
            <a class="btn btn-sm" href="/domains"><i class="bx bx-globe"></i> {{ $domains->isEmpty() ? __('Eigene Domain verwenden') : __('Domains verwalten') }}</a>
        </div>
    </div>
    @if($top->isNotEmpty())
        <div class="card mt-4"><h2 class="mb-2">{{ __('Meistbesuchte Personen (30 Tage)') }}</h2>
            <div class="overflow-x-auto"><table class="table">
                <tr><th class="text-left">{{ __('Name') }}</th><th class="text-right">{{ __('Aufrufe') }}</th><th class="text-right">{{ __('Klicks') }}</th></tr>
                @foreach($top as $row)<tr><td><a class="text-primary" href="/company/team/{{ $row['employee']->id }}">{{ $row['employee']->name }}</a></td><td class="text-right">{{ $row['views'] }}</td><td class="text-right">{{ $row['clicks'] }}</td></tr>@endforeach
            </table></div>
        </div>
    @endif
    @if($report && $report['views'] > 0)
        <div class="card mt-4"><h2 class="mb-2">{{ __('Aufrufe der letzten 14 Tage') }}: {{ $report['views'] }}</h2><x-chart :days="$report['days']" /></div>
    @endif
</x-layout>
