@props(['title', 'rows'])
<div class="card">
    <h2 class="mb-3">{{ $title }}</h2>
    @forelse($rows as $label => $total)
        <div class="mb-2 text-sm">
            <div class="flex justify-between gap-3"><span class="truncate">{{ $label }}</span><span class="text-muted">{{ $total }}</span></div>
            <div class="h-1.5 rounded-full bg-panel2"><div class="h-1.5 rounded-full bg-primary" style="width: {{ round($total / max($rows) * 100) }}%"></div></div>
        </div>
    @empty
        <p class="text-sm text-muted">{{ __('Noch keine Daten.') }}</p>
    @endforelse
</div>
