<x-layout :title="__('Übersicht')">
    @if($report)
        <div class="grid gap-4 sm:grid-cols-4">
            @foreach(['views' => 'Aufrufe', 'visitors' => 'Besucher', 'clicks' => 'Klicks', 'conversions' => 'Conversions'] as $key => $label)
                <div class="card card-hover"><div class="label">{{ __($label) }} · 14 {{ __('Tage') }}</div><div class="text-3xl font-semibold">{{ $report[$key] }}</div></div>
            @endforeach
        </div>
        <div class="card mt-4"><x-chart :days="$report['days']" /></div>
    @endif
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-3">{{ __('Zuletzt bearbeitet') }}</h2>
            @forelse($profiles as $profile)
                <a class="nav-link justify-between" href="/profiles/{{ $profile->id }}/edit"><span>{{ $profile->title }}</span><span class="badge {{ $profile->published_version_id ? 'badge-on' : '' }}">{{ $profile->published_version_id ? __('Live') : __('Entwurf') }}</span></a>
            @empty
                <p class="text-sm text-muted">{{ __('Noch kein Profil.') }} <a class="text-primary" href="/profiles">{{ __('Jetzt erstellen') }}</a></p>
            @endforelse
        </div>
        <div class="card">
            <h2 class="mb-3">{{ __('Neue Anfragen') }}</h2>
            @forelse($submissions as $s)
                <a class="nav-link justify-between" href="/inbox"><span class="truncate">{{ $s->data['name'] }} · {{ $s->profile->title }}</span><span class="text-xs">{{ dt($s->created_at) }}</span></a>
            @empty
                <p class="text-sm text-muted">{{ __('Keine Anfragen.') }}</p>
            @endforelse
        </div>
    </div>
</x-layout>
