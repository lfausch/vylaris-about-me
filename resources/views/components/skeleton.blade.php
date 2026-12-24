@props(['variant' => 'lines', 'rows' => 3])
{{-- Placeholder with the shape of the content that follows; announces itself once to screen readers. --}}
<div role="status" {{ $attributes }}>
    <span class="sr-only">{{ __('Wird geladen …') }}</span>
    <div aria-hidden="true">
        @if($variant === 'card')
            <div class="card space-y-3"><span class="skeleton h-4 w-1/3"></span>@foreach(range(1, $rows) as $i)<span class="skeleton h-3 {{ $i === $rows ? 'w-2/3' : 'w-full' }}"></span>@endforeach</div>
        @elseif($variant === 'table')
            <div class="space-y-2">@foreach(range(1, $rows) as $i)<div class="flex items-center gap-3"><span class="skeleton h-9 w-9 shrink-0 !rounded-full"></span><span class="skeleton h-4 flex-1"></span><span class="skeleton h-4 w-16"></span></div>@endforeach</div>
        @elseif($variant === 'stat')
            <div class="space-y-2"><span class="skeleton h-3 w-20"></span><span class="skeleton h-7 w-28"></span></div>
        @else
            <div class="space-y-2">@foreach(range(1, $rows) as $i)<span class="skeleton h-3 {{ $i === $rows ? 'w-2/3' : 'w-full' }}"></span>@endforeach</div>
        @endif
    </div>
</div>
