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
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" {{ $attributes->class('input') }}>
        @endif
    @endif
</div>
