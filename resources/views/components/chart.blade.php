@props(['days'])
@php $max = max(1, ...array_map(fn ($d) => max($d['view'], $d['click']), array_values($days))); $n = count($days); @endphp
<svg viewBox="0 0 {{ $n * 20 }} 130" preserveAspectRatio="none" class="h-48 w-full" role="img" aria-label="{{ __('Aufrufe und Klicks pro Tag') }}">
    @foreach($days as $day => $row)
        <g>
            <title>{{ dt($day, false) }}: {{ $row['view'] }} {{ __('Aufrufe') }}, {{ $row['click'] }} {{ __('Klicks') }}</title>
            <rect x="{{ $loop->index * 20 }}" y="0" width="20" height="130" fill="transparent" />
            <rect x="{{ $loop->index * 20 + 3 }}" y="{{ 128 - $row['view'] / $max * 124 }}" width="8" height="{{ $row['view'] / $max * 124 + 1 }}" rx="2" fill="var(--primary)" />
            <rect x="{{ $loop->index * 20 + 11 }}" y="{{ 128 - $row['click'] / $max * 124 }}" width="6" height="{{ $row['click'] / $max * 124 + 1 }}" rx="2" fill="var(--accent)" opacity=".55" />
        </g>
    @endforeach
</svg>
<div class="flex justify-between text-xs text-muted"><span>{{ dt(array_key_first($days), false) }}</span><span><span class="text-primary">■</span> {{ __('Aufrufe') }} <span class="text-accent opacity-60">■</span> {{ __('Klicks') }}</span><span>{{ dt(array_key_last($days), false) }}</span></div>
