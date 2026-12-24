<x-layout :title="__('Analytics')">
    <x-slot:actions><a class="btn btn-sm" href="/analytics/export/csv?{{ http_build_query(request()->query()) }}"><i class="bx bx-download"></i> CSV</a><a class="btn btn-sm" href="/analytics/export/pdf?{{ http_build_query(request()->query()) }}"><i class="bx bxs-file-pdf"></i> PDF</a></x-slot:actions>
    <form method="get" class="card mb-4 grid gap-x-3 sm:grid-cols-3 lg:grid-cols-7">
        <x-field name="from" type="date" :label="__('Von')" :value="$from->toDateString()" />
        <x-field name="to" type="date" :label="__('Bis')" :value="$to->toDateString()" />
        <x-field name="profile_id" type="select" :label="__('Seite')" :value="$filter['profile_id'] ?? ''" :options="['' => __('Alle')] + $profiles->pluck('title', 'id')->all()" />
        <x-field name="compare_id" type="select" :label="__('Vergleichen mit')" :value="$filter['compare_id'] ?? ''" :options="['' => '–'] + $profiles->pluck('title', 'id')->all()" />
        <x-field name="campaign" :label="__('UTM-Kampagne')" :value="$filter['campaign'] ?? ''" />
        <x-field name="device" type="select" :label="__('Gerät')" :value="$filter['device'] ?? ''" :options="['' => __('Alle'), 'desktop' => 'Desktop', 'mobile' => 'Mobile', 'tablet' => 'Tablet']" />
        <button class="btn btn-primary mb-3 self-end">{{ __('Anwenden') }}</button>
    </form>
    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach(['views' => 'Aufrufe', 'visitors' => 'Besucher', 'clicks' => 'Klicks', 'ctr' => 'Klickrate %', 'conversions' => 'Conversions', 'conversion_rate' => 'Conversion %'] as $key => $label)
            <div class="card card-hover !p-4"><div class="label">{{ __($label) }}</div><div class="text-2xl font-semibold">{{ $report[$key] }}</div>
                <div class="text-xs text-muted">{{ __('Vorzeitraum') }}: {{ $previous[$key] }}</div>
                @if($comparison)<div class="text-xs text-primary">{{ __('Vergleich') }}: {{ $comparison[$key] }}</div>@endif</div>
        @endforeach
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-[1fr_18rem]">
        <div class="card"><x-chart :days="$report['days']" /></div>
        <div class="card" x-data="live"><h2>{{ __('Live') }}</h2><div x-show="visitors === null && ! failed"><x-skeleton variant="stat" /></div>
            <p x-show="failed" x-cloak class="text-sm text-amber-400" role="alert"><i class="bx bx-wifi-off" aria-hidden="true"></i> {{ __('Live-Daten gerade nicht erreichbar. Neuer Versuch alle 10 Sekunden.') }}</p>
            <div x-show="visitors !== null" x-cloak class="text-4xl font-semibold text-primary" x-text="visitors"></div><p class="mb-2 text-xs text-muted">{{ __('Besucher in den letzten 5 Minuten') }}</p>
            <template x-for="(e, i) in events" :key="i"><div class="flex justify-between text-xs"><span x-text="e.type + ' · ' + e.info"></span><span class="text-muted" x-text="e.ago"></span></div></template></div>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach(['sources' => 'Traffic-Quellen', 'referrers' => 'Referrer', 'countries' => 'Länder', 'devices' => 'Geräte', 'browsers' => 'Browser', 'systems' => 'Betriebssysteme', 'campaigns' => 'Kampagnen', 'components' => 'Komponenten (Klicks)', 'events' => 'Eigene Events'] as $key => $label)
            <x-bars :title="__($label)" :rows="$report[$key]" />
        @endforeach
    </div>
    <div class="card mt-4"><h2 class="mb-2">{{ __('Conversion-Ziele') }}</h2>
        <div class="table-wrap"><table class="table">@foreach($report['goals'] as $i => $goal)<tr><td>{{ $goal['name'] }}</td><td>{{ $goal['count'] }}</td><td>{{ $goal['rate'] }} %</td><td class="text-right"><x-delete :action="'/analytics/goals/'.$goals[$i]->id" /></td></tr>@endforeach</table></div>
        <form method="post" action="/analytics/goals" class="mt-3 grid gap-2 sm:grid-cols-4">@csrf
            <x-field name="name" :label="__('Name')" required /><x-field name="type" type="select" :label="__('Ereignis')" :options="['click' => __('Klick'), 'conversion' => __('Conversion'), 'custom' => __('Eigenes Event')]" />
            <x-field name="match" :label="__('Nur Event/Komponenten-ID (optional)')" /><button class="btn mb-3 self-end">{{ __('Ziel anlegen') }}</button></form>
    </div>
</x-layout>
