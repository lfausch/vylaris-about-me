@props(['text', 'label' => null])
<button type="button" x-data="{ copied: false }" {{ $attributes->class('btn btn-sm') }} @click="navigator.clipboard.writeText(@js($text)); copied = true; setTimeout(() => copied = false, 2000)">
    <i class="bx" :class="copied ? 'bx-check' : 'bx-copy'"></i> <span x-text="copied ? @js(__('Kopiert')) : @js($label ?? __('Kopieren'))"></span>
</button>
