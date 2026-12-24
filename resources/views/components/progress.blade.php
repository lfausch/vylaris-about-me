@props(['value' => null, 'label' => null, 'ring' => false, 'size' => 56, 'warn' => 85])
@php
    // No value means no known progress: show an indeterminate indicator instead of inventing a number.
    $known = $value !== null;
    $pct = $known ? max(0, min(100, (float) $value)) : null;
    $tone = ! $known ? null : ($pct >= 100 ? 'error' : ($pct >= $warn ? 'warning' : null));
    $radius = 20;
    $circumference = 2 * M_PI * $radius;
@endphp
@if($ring)
    <div {{ $attributes->class('relative inline-grid place-items-center') }} style="width: {{ $size }}px; height: {{ $size }}px" role="progressbar" aria-label="{{ $label }}" @if($known) aria-valuenow="{{ round($pct) }}" aria-valuemin="0" aria-valuemax="100" @endif>
        <svg viewBox="0 0 48 48" class="-rotate-90" width="{{ $size }}" height="{{ $size }}" aria-hidden="true">
            <circle cx="24" cy="24" r="{{ $radius }}" fill="none" stroke="var(--line)" stroke-width="4"/>
            @if($known)<circle cx="24" cy="24" r="{{ $radius }}" fill="none" stroke="{{ $tone === 'error' ? 'var(--bad)' : ($tone === 'warning' ? 'var(--warn)' : 'var(--primary)') }}" stroke-width="4" stroke-linecap="round" stroke-dasharray="{{ round($circumference, 2) }}" stroke-dashoffset="{{ round($circumference * (1 - $pct / 100), 2) }}"/>@endif
        </svg>
        @if($known)<span class="absolute text-xs font-semibold">{{ round($pct) }}%</span>@endif
    </div>
@else
    <div {{ $attributes }}>
        @if($label)<div class="mb-1 flex justify-between text-xs text-muted"><span>{{ $label }}</span>@if($known)<span>{{ round($pct) }}%</span>@endif</div>@endif
        <div class="progress {{ $known ? '' : 'indeterminate' }}" @if($tone) data-tone="{{ $tone }}" @endif role="progressbar" aria-label="{{ $label ?? __('Fortschritt') }}" @if($known) aria-valuenow="{{ round($pct) }}" aria-valuemin="0" aria-valuemax="100" @endif><span @if($known) style="width: {{ $pct }}%" @endif></span></div>
    </div>
@endif
