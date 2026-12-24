@props(['at'])
@php
    $moment = $at ? \Carbon\Carbon::parse($at)->setTimezone(auth()->user()?->timezone ?? 'Europe/Zurich')->locale(app()->getLocale()) : null;
@endphp
{{-- Relative for quick scanning, exact on hover and for assistive technology. --}}
@if($moment)<time datetime="{{ $moment->toIso8601String() }}" title="{{ $moment->isoFormat('L LT') }}" {{ $attributes }}>{{ $moment->diffForHumans() }}</time>@else<span {{ $attributes }}>–</span>@endif
