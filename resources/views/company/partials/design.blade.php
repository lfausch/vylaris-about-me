<form method="post" action="/company/design" enctype="multipart/form-data" class="card">@csrf @method('PUT')
    <h2 class="mb-1">{{ __('Logo und Design') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Gilt für die Firmenseite und die persönlichen Seiten.') }}</p>
    @if($settings['logo'])
        <img src="{{ route('media.show', $settings['logo']) }}" alt="{{ __('Logo') }}" class="mb-2 h-16 rounded-lg">
        <x-field name="remove_logo" type="checkbox" :label="__('Logo entfernen')" />
    @endif
    <x-field name="logo" type="file" :label="__('Logo (PNG, JPG oder WebP, höchstens 5 MB)')" accept="image/png,image/jpeg,image/webp" />
    <fieldset class="mb-3"><legend class="label">{{ __('Theme') }}</legend>
        @include('partials.theme-picker', ['selected' => $settings['theme_id']])
    </fieldset>
    <div x-data="{ on: @js($settings['color'] !== '') }">
        <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="use_color" value="1" x-model="on" class="accent-[var(--primary)]"> {{ __('Eigene Firmenfarbe verwenden') }}</label>
        <div x-show="on" x-cloak><x-field name="color" type="color" :label="__('Firmenfarbe')" :value="$settings['color'] ?: '#22d3ee'" /></div>
    </div>
    @include('company.partials.submit')
</form>
