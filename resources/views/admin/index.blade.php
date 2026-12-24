<x-layout :title="__('Übersicht')">
    <div class="card mb-4">
        <h2 class="mb-3">{{ __('Zu erledigen') }}</h2>
        @forelse($todos as [$icon, $text, $url, $action])
            <div class="flex flex-wrap items-center gap-3 border-t border-line py-2 first-of-type:border-0"><i class="bx {{ $icon }} text-xl text-primary"></i><span class="min-w-0 flex-1 text-sm">{{ $text }}</span><a class="btn btn-sm" href="{{ $url }}">{{ $action }}</a></div>
        @empty
            <p class="text-sm"><i class="bx bx-check-circle text-primary"></i> {{ __('Alles in Ordnung.') }}</p>
        @endforelse
    </div>
    <div class="grid gap-4 sm:grid-cols-3">@foreach(['Organisationen' => '/admin/organizations', 'Benutzer' => '/admin/users', 'Seiten' => null] as $label => $url)<{{ $url ? 'a' : 'div' }} class="card {{ $url ? 'card-hover' : '' }}" @if($url) href="{{ $url }}" @endif><div class="label">{{ __($label) }}</div><div class="text-3xl font-semibold">{{ $counts[$label] }}</div></{{ $url ? 'a' : 'div' }}>@endforeach</div>
    <details id="technik" class="mt-4" @if(! $metrics['cron_ok']) open @endif><summary class="cursor-pointer text-sm text-muted">{{ __('Technische Details') }}</summary>
    <div class="card mt-4"><h2 class="mb-2">{{ __('Systemzustand') }}</h2><div class="table-wrap"><table class="table">
        @foreach(['database' => 'Datenbank erreichbar', 'database_ms' => 'Datenbank (ms)', 'load' => 'CPU-Last (1 min)', 'memory_percent' => 'RAM belegt %', 'disk_percent' => 'Speicher belegt %', 'queued_jobs' => 'Wartende Jobs', 'failed_jobs' => 'Fehlgeschlagene Jobs', 'cron_ok' => 'Cron läuft', 'avg_response_ms' => 'Antwortzeit (ms)', 'error_rate' => 'Fehlerquote %', 'api_requests_24h' => 'API-Aufrufe 24 h', 'mail_failed' => 'Fehlgeschlagene E-Mails', 'last_backup' => 'Letztes Backup'] as $key => $label)
            <tr><td>{{ __($label) }}</td><td>{{ is_bool($metrics[$key]) ? ($metrics[$key] ? __('Ja') : __('Nein')) : ($metrics[$key] ?? '–') }}</td></tr>
        @endforeach
    </table></div></div>
    @if($history->count() > 1)
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach(['avg_response_ms' => 'Antwortzeit (ms)', 'memory_percent' => 'RAM belegt %', 'disk_percent' => 'Speicher belegt %'] as $key => $label)
                @php $values = $history->map(fn ($m) => (float) ($m->values[$key] ?? 0)); $max = max(1, $values->max()); @endphp
                <div class="card"><div class="label">{{ __($label) }} · {{ __('Verlauf') }}</div><svg viewBox="0 0 {{ $values->count() - 1 }} 40" preserveAspectRatio="none" class="h-20 w-full" role="img" aria-label="{{ __($label) }}"><polyline fill="none" stroke="var(--primary)" stroke-width="1.5" vector-effect="non-scaling-stroke" points="{{ $values->map(fn ($v, $i) => $i.','.(39 - $v / $max * 38))->implode(' ') }}"/></svg></div>
            @endforeach
        </div>
    @endif
    <div class="card mt-4 text-sm"><h2 class="mb-2">Cron</h2>
        <p>{{ __('Einen der beiden Aufrufe als Cronjob einrichten, am besten jede Minute:') }}</p>
        <code class="mt-2 block select-all break-all">php {{ base_path('artisan') }} platform cron</code>
        <code class="mt-2 block select-all break-all">{{ $cronUrl }}</code>
        <p class="mt-2 text-xs text-muted">{{ __('Die Adresse ist geheim: wer sie kennt, kann die Hintergrundaufgaben anstossen.') }}</p>
    </div>
    <p class="mt-3 text-xs text-muted">{{ __('Externe Überwachung:') }} <code>/up</code>, <code>/status</code> (JSON)</p>
    </details>
</x-layout>
