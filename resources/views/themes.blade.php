<x-layout :title="__('Themes')">
    @php $labels = ['mode' => 'Modus', 'bg' => 'Hintergrund', 'bg2' => 'Verlauf', 'surface' => 'Karten', 'text' => 'Text', 'muted' => 'Nebentext', 'primary' => 'Primärfarbe', 'on_primary' => 'Text auf Primär', 'accent' => 'Akzent', 'radius' => 'Radius', 'shadow' => 'Schatten', 'font' => 'Schrift', 'button' => 'Buttons', 'card' => 'Kartenstil', 'spacing' => 'Abstände', 'nav' => 'Navigation']; @endphp
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($themes->push(new \App\Models\Theme(['name' => '', 'tokens' => config('themes.default')])) as $theme)
            @php $own = $theme->exists && $theme->organization_id; $tokens = ($theme->tokens ?? []) + config('themes.default'); @endphp
            <div class="card card-hover" x-data="{ open: false }">
                <div class="mb-3 rounded-xl p-4" style="background:linear-gradient(160deg, {{ $tokens['bg'] }}, {{ $tokens['bg2'] }});color:{{ $tokens['text'] }}">
                    <div class="p-3" style="background:{{ $tokens['surface'] }};border-radius:{{ $tokens['radius'] }}px">{{ $theme->name ?: __('Neues Theme') }}
                        <div class="mt-2 py-1 text-center text-sm font-semibold" style="background:{{ $tokens['primary'] }};color:{{ $tokens['on_primary'] }};border-radius:{{ $tokens['radius'] }}px">{{ __('Button') }}</div>
                    </div>
                </div>
                <div class="flex gap-2">
                    @if($own || ! $theme->exists)<button type="button" class="btn btn-sm" @click="open = !open"><i class="bx {{ $theme->exists ? 'bx-edit' : 'bx-plus' }}"></i> {{ $theme->exists ? __('Bearbeiten') : __('Erstellen') }}</button>@endif
                    @if($theme->exists)<form method="post" action="/themes/{{ $theme->id }}/duplicate">@csrf<button class="btn btn-sm"><i class="bx bx-copy"></i> {{ __('Duplizieren') }}</button></form>@endif
                    @if($own)<span class="ml-auto"><x-delete :action="'/themes/'.$theme->id" /></span>@endif
                </div>
                @if($own || ! $theme->exists)
                    <form method="post" action="/themes{{ $theme->exists ? '/'.$theme->id : '' }}" x-show="open" x-cloak x-transition class="mt-3 grid grid-cols-2 gap-x-2">@csrf @if($theme->exists) @method('PUT') @endif
                        <div class="col-span-2"><x-field name="name" :label="__('Name')" :value="$theme->name" required /></div>
                        @foreach($tokens as $key => $value)
                            @if(isset(config('themes.choices')[$key]))<x-field :name="'tokens['.$key.']'" type="select" :label="__($labels[$key])" :value="$value" :options="array_combine(config('themes.choices')[$key], config('themes.choices')[$key])" />
                            @else<x-field :name="'tokens['.$key.']'" :type="is_int(config('themes.default')[$key]) ? 'number' : 'color'" :label="__($labels[$key])" :value="$value" />@endif
                        @endforeach
                        <div class="col-span-2"><button class="btn btn-primary">{{ __('Speichern') }}</button></div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</x-layout>
