<x-layout :title="__('Monitoring')">
    @include('admin.nav')
    @if($alerts)<div class="card mb-4 !border-red-400/60" role="alert"><i class="bx bx-error text-red-400"></i> {{ __('Warnungen') }}: {{ implode(', ', $alerts) }}</div>@endif
    @if($update)<div class="card mb-4"><i class="bx bx-download text-primary"></i> {{ __('Version :version ist verfügbar.', ['version' => $update['version']]) }} <a class="text-primary" href="/admin/updates">{{ __('Zu den Updates') }}</a></div>@endif
    <div class="grid gap-4 sm:grid-cols-4">@foreach($counts as $label => $value)<div class="card card-hover"><div class="label">{{ __($label) }}</div><div class="text-3xl font-semibold">{{ $value }}</div></div>@endforeach</div>
    <div class="card mt-4"><h2 class="mb-2">{{ __('Systemzustand') }}</h2><table class="table">
        @foreach(['database' => 'Datenbank erreichbar', 'database_ms' => 'Datenbank (ms)', 'load' => 'CPU-Last (1 min)', 'memory_percent' => 'RAM belegt %', 'disk_percent' => 'Speicher belegt %', 'queued_jobs' => 'Wartende Jobs', 'failed_jobs' => 'Fehlgeschlagene Jobs', 'cron_ok' => 'Cron läuft', 'avg_response_ms' => 'Antwortzeit (ms)', 'error_rate' => 'Fehlerquote %', 'api_requests_24h' => 'API-Aufrufe 24 h', 'mail_failed' => 'Fehlgeschlagene E-Mails', 'last_backup' => 'Letztes Backup', 'license' => 'Lizenz'] as $key => $label)
            <tr><td>{{ __($label) }}</td><td>{{ is_bool($metrics[$key]) ? ($metrics[$key] ? __('Ja') : __('Nein')) : ($metrics[$key] ?? '–') }}</td></tr>
        @endforeach
    </table></div>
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
</x-layout>
