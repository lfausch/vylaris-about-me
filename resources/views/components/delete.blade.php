@props(['action', 'label' => null, 'icon' => 'bx-trash'])
<form method="post" action="{{ $action }}" class="inline" data-confirm="{{ __('Wirklich ausführen?') }}">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-danger" aria-label="{{ $label ?? __('Löschen') }}"><i class="bx {{ $icon }}"></i>{{ $label }}</button>
</form>
