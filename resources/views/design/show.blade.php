<x-layout :title="__('Design')">
    <x-slot:actions>
        @if($profile->published_version_id)<a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Live-Seite') }}</a>@endif
        <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/edit"><i class="bx bx-edit"></i> {{ __('Inhalte bearbeiten') }}</a>
        <form method="post" action="/profiles/{{ $profile->id }}/publish">@csrf<button class="btn btn-sm btn-primary"><i class="bx bx-rocket"></i> {{ __('Veröffentlichen') }}</button></form>
    </x-slot:actions>

    @if($profiles->count() > 1)
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach($profiles as $item)<a class="btn btn-sm {{ $item->id === $profile->id ? 'btn-primary' : '' }}" href="/design/{{ $item->id }}">{{ $item->title }}</a>@endforeach
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="post" action="/design/{{ $profile->id }}" enctype="multipart/form-data" class="space-y-4" x-data="autosave" @change="save()">
            @csrf @method('PUT')
            <p class="text-xs text-muted" role="status">
                <span x-show="status === 'idle'">{{ __('Änderungen werden sofort als Entwurf gespeichert. Für Besucher gelten sie nach dem Veröffentlichen.') }}</span>
                <span x-show="status === 'saving'" x-cloak><i class="bx bx-loader-alt bx-spin"></i> {{ __('Speichert…') }}</span>
                <span x-show="status === 'saved'" x-cloak><i class="bx bx-check"></i> {{ __('Entwurf gespeichert') }}</span>
                <span x-show="status === 'error'" x-cloak class="text-red-400" x-text="error"></span>
            </p>

            <section class="card">
                <h2 class="mb-3">{{ __('Theme') }}</h2>
                @include('partials.theme-picker', ['selected' => $profile->theme_id])
            </section>

            <section class="card space-y-4">
                <h2>{{ __('Anpassen') }}</h2>
                <fieldset>
                    <legend class="label">{{ __('Akzentfarbe') }}</legend>
                    @php $swatches = ['#22d3ee', '#3b82f6', '#8b5cf6', '#ec4899', '#ef4444', '#f97316', '#facc15', '#22c55e']; $primary = $design['primary'] ?? ''; @endphp
                    <div class="flex flex-wrap items-center gap-2" x-data="{ custom: @js(in_array($primary, $swatches, true) || $primary === '' ? '#14b8a6' : $primary) }">
                        <label class="chip"><input type="radio" name="primary" value="" @checked($primary === '')><span>{{ __('Wie Theme') }}</span></label>
                        @foreach($swatches as $color)
                            <label class="dot" style="--c: {{ $color }}"><input type="radio" name="primary" value="{{ $color }}" @checked($primary === $color) aria-label="{{ $color }}"><span></span></label>
                        @endforeach
                        <label class="chip"><input type="radio" name="primary" x-ref="own" :value="custom" @checked($primary !== '' && ! in_array($primary, $swatches, true))><span>{{ __('Eigene') }}</span></label>
                        <input type="color" class="input !h-9 !w-14 !p-1" x-model="custom" @change.stop="$refs.own.checked = true; $nextTick(() => $refs.own.dispatchEvent(new Event('change', { bubbles: true })))" aria-label="{{ __('Eigene Farbe') }}">
                    </div>
                </fieldset>
                @foreach([
                    'font' => ['Schrift', ['sans' => 'Modern', 'serif' => 'Klassisch', 'rounded' => 'Rund', 'mono' => 'Technisch']],
                    'button' => ['Buttons', ['solid' => 'Gefüllt', 'soft' => 'Sanft', 'outline' => 'Umriss']],
                    'corners' => ['Ecken', ['square' => 'Eckig', 'rounded' => 'Abgerundet', 'pill' => 'Pille']],
                    'card' => ['Rahmen um Blöcke', ['glass' => 'Glas', 'flat' => 'Fläche', 'outline' => 'Linie', 'none' => 'Ohne']],
                    'links' => ['Anordnung der Links', ['list' => 'Untereinander', 'grid' => 'Kacheln']],
                    'effect' => ['Effekt', ['none' => 'Keiner', 'snow' => 'Schnee', 'fireflies' => 'Glühwürmchen', 'confetti' => 'Konfetti']],
                ] as $name => [$label, $options])
                    <fieldset>
                        <legend class="label">{{ __($label) }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @unless(in_array($name, ['links', 'effect'], true))<label class="chip"><input type="radio" name="{{ $name }}" value="" @checked(empty($design[$name]))><span>{{ __('Wie Theme') }}</span></label>@endunless
                            @foreach($options as $value => $text)
                                <label class="chip"><input type="radio" name="{{ $name }}" value="{{ $value }}" @checked(($design[$name] ?? (in_array($name, ['links', 'effect'], true) ? array_key_first($options) : '')) === $value)><span>{{ __($text) }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ring" value="1" @checked(! empty($design['ring'])) class="accent-[var(--primary)]"> {{ __('Drehender Ring um das Profilbild') }}</label>
            </section>

            <section class="card">
                <h2 class="mb-3">{{ __('Hintergrundbild') }}</h2>
                <label class="mb-3 block"><span class="label">{{ __('Neues Bild hochladen (höchstens 5 MB)') }}</span><input type="file" name="upload" accept="image/png,image/jpeg,image/webp" class="input" x-ref="upload"></label>
                <div class="flex flex-wrap gap-2">
                    <label class="chip"><input type="radio" name="background_image" value="" @checked(empty($design['background_image']))><span>{{ __('Ohne Bild') }}</span></label>
                    @foreach($images as $image)
                        <label class="picture"><input type="radio" name="background_image" value="{{ $image->uuid }}" @checked(($design['background_image'] ?? '') === $image->uuid) aria-label="{{ $image->name }}"><img src="{{ route('media.show', $image->uuid) }}?thumb=1" alt="" loading="lazy"></label>
                    @endforeach
                </div>
            </section>
            <noscript><button class="btn btn-primary">{{ __('Speichern') }}</button></noscript>
        </form>

        <div>@include('partials.device-preview', ['src' => "/profiles/{$profile->id}/preview"])</div>
    </div>
</x-layout>
