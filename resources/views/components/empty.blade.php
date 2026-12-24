@props(['title', 'icon' => 'bx-folder-open', 'tone' => null])
{{-- Empty or failed content: what is missing, why, and what to do next. --}}
<div {{ $attributes->class('state') }} @if($tone) data-tone="{{ $tone }}" @endif>
    <span class="state-icon"><i class="bx {{ $icon }}" aria-hidden="true"></i></span>
    <h3 class="font-semibold">{{ $title }}</h3>
    @if($slot->isNotEmpty())<p class="max-w-sm text-sm text-muted">{{ $slot }}</p>@endif
    @isset($action)<div class="mt-3 flex flex-wrap justify-center gap-2">{{ $action }}</div>@endisset
</div>
