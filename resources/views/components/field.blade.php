@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '-', $key).'-'.substr(md5(uniqid()), 0, 4));
    $current = $type === 'password' ? null : old($key, $value);
@endphp
<div class="mb-3">
    @if($type === 'checkbox')
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $name }}" value="1" @checked($current) {{ $attributes->class('accent-[var(--primary)]') }}> <span>{{ $label }}</span></label>
    @else
        <label class="label" for="{{ $id }}">{{ $label }}</label>
        @if($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->class('input')->merge(['rows' => 4]) }}>{{ $current }}</textarea>
        @elseif($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class('input') }}>
                @foreach($options as $option => $text)<option value="{{ $option }}" @selected((string) $current === (string) $option)>{{ $text }}</option>@endforeach
            </select>
        @elseif($type === 'password')
            <div class="relative" x-data="{ show: false }">
                <input id="{{ $id }}" :type="show ? 'text' : 'password'" type="password" name="{{ $name }}" {{ $attributes->class('input !pr-11') }}>
                <button type="button" class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-muted hover:text-primary" @click="show = !show" :aria-pressed="show" aria-label="{{ __('Passwort anzeigen') }}"><i class="bx text-lg" :class="show ? 'bx-hide' : 'bx-show'"></i></button>
            </div>
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" {{ $attributes->class('input') }}>
        @endif
    @endif
</div>
