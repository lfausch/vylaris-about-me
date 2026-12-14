<x-layout :title="$profile->title">
<x-slot:actions>
    <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/preview" target="_blank" rel="noopener"><i class="bx bx-show"></i> {{ __('Vorschau') }}</a>
    @if($profile->published_version_id)
        <a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Live-Seite') }}</a>
        <x-delete :action="'/profiles/'.$profile->id.'/publish'" :label="__('Zurückziehen')" icon="bx-hide" />
    @endif
    <form method="post" action="/profiles/{{ $profile->id }}/publish">@csrf<button class="btn btn-sm btn-primary"><i class="bx bx-rocket"></i> {{ __('Veröffentlichen') }}</button></form>
</x-slot:actions>

@php $data = ['schema' => $schema, 'media' => $media, 'components' => $state['components'], 'design' => $state['design'], 'saveUrl' => "/profiles/{$profile->id}/draft"]; @endphp
<div x-data="builder({{ Js::from($data) }})" @keydown.window.ctrl.z.prevent="step(-1)" @keydown.window.ctrl.y.prevent="step(1)">
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-sm" @click="step(-1)" :disabled="index === 0" title="Ctrl+Z"><i class="bx bx-undo"></i> {{ __('Rückgängig') }}</button>
        <button type="button" class="btn btn-sm" @click="step(1)" :disabled="index >= history.length - 1" title="Ctrl+Y"><i class="bx bx-redo"></i> {{ __('Wiederholen') }}</button>
        <button type="button" class="btn btn-sm" :class="device === 'desktop' && 'btn-primary'" @click="device = 'desktop'"><i class="bx bx-desktop"></i> {{ __('Desktop') }}</button>
        <button type="button" class="btn btn-sm" :class="device === 'mobile' && 'btn-primary'" @click="device = 'mobile'"><i class="bx bx-mobile"></i> {{ __('Smartphone') }}</button>
        <span class="ml-auto text-xs text-muted" role="status">
            <span x-show="status === 'saved'">{{ __('Entwurf gespeichert') }}</span>
            <span x-show="status === 'saving'" x-cloak>{{ __('Speichert…') }}</span>
            <span x-show="status === 'dirty'" x-cloak>{{ __('Nicht gespeichert') }}</span>
        </span>
    </div>
    <div class="card mb-3 !border-red-400/50 !p-3 text-sm" x-show="error" x-cloak x-text="error" role="alert"></div>

    <div class="grid gap-4 xl:grid-cols-[17rem_minmax(0,1fr)_22rem]">
        <section class="card !p-3 self-start" aria-label="{{ __('Komponenten') }}">
            <div x-ref="list" class="space-y-1">
                <template x-for="c in components" :key="c.uid">
                    <div :data-uid="c.uid" class="flex items-center gap-2 rounded-xl border px-2 py-2 text-sm transition" :class="selected === c.uid ? 'border-primary bg-panel2' : 'border-line'">
                        <i class="bx bx-grid-vertical cursor-grab text-muted" data-handle></i>
                        <button type="button" class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 text-left" @click="selected = c.uid">
                            <i class="bx" :class="schema[c.type]?.icon"></i><span class="truncate" x-text="c.config.title || c.config.heading || c.config.name || schema[c.type]?.label || c.type" :class="!c.active && 'line-through opacity-50'"></span>
                        </button>
                        <button type="button" class="cursor-pointer text-muted" @click="c.active = !c.active" aria-label="{{ __('Sichtbarkeit') }}"><i class="bx" :class="c.active ? 'bx-show' : 'bx-hide'"></i></button>
                        <button type="button" class="cursor-pointer text-muted" @click="duplicate(c)" aria-label="{{ __('Duplizieren') }}"><i class="bx bx-copy"></i></button>
                        <button type="button" class="cursor-pointer text-red-400" @click="remove(c)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button>
                    </div>
                </template>
            </div>
            <h2 class="mb-2 mt-4">{{ __('Hinzufügen') }}</h2>
            <div class="grid grid-cols-2 gap-1">
                <template x-for="(def, type) in schema" :key="type">
                    <button type="button" class="btn btn-sm !justify-start" @click="add(type)"><i class="bx" :class="def.icon"></i><span class="truncate" x-text="def.label"></span></button>
                </template>
            </div>
        </section>

        <section>
            <div x-show="design.layout === 'free'" x-cloak class="card mb-3 !p-3">
                <p class="label">{{ __('Freie Positionierung: Blöcke ziehen. Auf dem Smartphone werden sie untereinander gestapelt.') }}</p>
                <div x-ref="canvas" class="relative w-full overflow-hidden rounded-xl border border-dashed border-line" :style="`aspect-ratio:${design.width}/${design.height}`">
                    <template x-for="c in components" :key="c.uid">
                        <button type="button" class="absolute h-10 cursor-move touch-none truncate rounded-lg border bg-panel2 px-2 text-left text-xs" :class="selected === c.uid ? 'border-primary' : 'border-line'"
                            :style="`left:${c.style.x ?? 0}%;top:${(c.style.y ?? 0) / design.height * 100}%;width:${c.style.w ?? 100}%`" @pointerdown.prevent="drag($event, c)" x-text="schema[c.type]?.label"></button>
                    </template>
                </div>
            </div>
            <div class="mx-auto overflow-hidden rounded-2xl border border-line transition-all duration-300" :class="device === 'mobile' ? 'max-w-[390px]' : 'max-w-full'">
                <iframe x-ref="preview" src="/profiles/{{ $profile->id }}/preview" class="h-[72vh] w-full bg-black" title="{{ __('Vorschau') }}"></iframe>
            </div>
        </section>

        <section class="card self-start !p-3">
            <div class="mb-3 flex gap-1" role="tablist">
                @foreach(['content' => 'Inhalt', 'style' => 'Stil', 'page' => 'Seite', 'settings' => 'Optionen'] as $tab => $label)
                    <button type="button" role="tab" class="btn btn-sm flex-1" :class="tab === '{{ $tab }}' && 'btn-primary'" @click="tab = '{{ $tab }}'">{{ __($label) }}</button>
                @endforeach
            </div>

            <div x-show="tab === 'content'">
                <template x-if="current">
                    <div :key="current.uid">
                        <template x-for="[name, field] in Object.entries(schema[current.type].fields)" :key="current.uid + name">
                            <div class="mb-3">
                                <span class="label" x-show="field[0] !== 'bool'" x-text="field[1]"></span>
                                <template x-if="['text','url','link','email','number'].includes(field[0])"><input class="input" :type="field[0] === 'number' ? 'number' : 'text'" x-model.lazy="current.config[name]" :aria-label="field[1]"></template>
                                <template x-if="field[0] === 'datetime'"><input class="input" type="datetime-local" x-model="current.config[name]" :aria-label="field[1]"></template>
                                <template x-if="['textarea','markdown','code'].includes(field[0])"><textarea class="input" :class="field[0] === 'code' && 'font-mono'" rows="5" x-model.lazy="current.config[name]" :aria-label="field[1]"></textarea></template>
                                <template x-if="field[0] === 'bool'"><label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="current.config[name]"><span x-text="field[1]"></span></label></template>
                                <template x-if="field[0] === 'select'"><select class="input" x-model="current.config[name]" :aria-label="field[1]"><template x-for="o in field[2]" :key="o"><option :value="o" x-text="o" :selected="o === current.config[name]"></option></template></select></template>
                                <template x-if="field[0] === 'media'"><select class="input" x-model="current.config[name]" :aria-label="field[1]"><option value="">–</option><template x-for="m in media" :key="m.uuid"><option :value="m.uuid" x-text="m.name" :selected="m.uuid === current.config[name]"></option></template></select></template>
                                <template x-if="field[0] === 'list'">
                                    <div>
                                        <template x-for="(row, i) in current.config[name]" :key="i">
                                            <div class="mb-2 rounded-xl border border-line p-2">
                                                <template x-for="[key, sub] in Object.entries(field[2])" :key="key">
                                                    <label class="mb-1 block text-xs text-muted">
                                                        <template x-if="sub[0] !== 'bool'"><span x-text="sub[1]"></span></template>
                                                        <template x-if="['text','url','link','email','number'].includes(sub[0])"><input class="input" x-model.lazy="row[key]"></template>
                                                        <template x-if="sub[0] === 'textarea'"><textarea class="input" rows="3" x-model.lazy="row[key]"></textarea></template>
                                                        <template x-if="sub[0] === 'datetime'"><input class="input" type="datetime-local" x-model="row[key]"></template>
                                                        <template x-if="sub[0] === 'bool'"><span class="flex items-center gap-2"><input type="checkbox" x-model="row[key]"><span x-text="sub[1]"></span></span></template>
                                                        <template x-if="sub[0] === 'select'"><select class="input" x-model="row[key]"><template x-for="o in sub[2]" :key="o"><option :value="o" x-text="o" :selected="o === row[key]"></option></template></select></template>
                                                        <template x-if="sub[0] === 'media'"><select class="input" x-model="row[key]"><option value="">–</option><template x-for="m in media" :key="m.uuid"><option :value="m.uuid" x-text="m.name" :selected="m.uuid === row[key]"></option></template></select></template>
                                                    </label>
                                                </template>
                                                <div class="flex gap-1">
                                                    <button type="button" class="btn btn-sm" :disabled="i === 0" @click="move(current.config[name], i, -1)" aria-label="{{ __('Nach oben') }}"><i class="bx bx-up-arrow-alt"></i></button>
                                                    <button type="button" class="btn btn-sm" :disabled="i === current.config[name].length - 1" @click="move(current.config[name], i, 1)" aria-label="{{ __('Nach unten') }}"><i class="bx bx-down-arrow-alt"></i></button>
                                                    <button type="button" class="btn btn-sm btn-danger ml-auto" @click="current.config[name].splice(i, 1)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button>
                                                </div>
                                            </div>
                                        </template>
                                        <button type="button" class="btn btn-sm" @click="addRow(name, field[2])"><i class="bx bx-plus"></i> {{ __('Eintrag') }}</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                        @if($plugins->isNotEmpty())
                            <p class="text-xs text-muted" x-show="current.type === 'plugin'">{{ __('Installationen:') }} {{ $plugins->map(fn ($i) => $i->id.' = '.$i->plugin->name)->implode(', ') }}</p>
                        @endif
                    </div>
                </template>
            </div>

            <div x-show="tab === 'style'" x-cloak>
                <template x-if="current">
                    <div :key="current.uid">
                        @foreach(['span' => ['Breite Desktop (1-12)', 1, 12, 12], 'mobile_span' => ['Breite Smartphone (1-12)', 1, 12, 12], 'padding' => ['Innenabstand', 0, 96, 16], 'margin' => ['Aussenabstand oben', 0, 96, 0], 'radius' => ['Eckenradius', 0, 48, 16], 'border' => ['Rahmenbreite', 0, 8, 0], 'size' => ['Schriftgrösse', 12, 28, 16], 'w' => ['Breite bei freier Position (%)', 10, 100, 100]] as $key => [$label, $min, $max, $default])
                            <label class="mb-2 block"><span class="label">{{ __($label) }}: <b x-text="current.style.{{ $key }} ?? '–'"></b></span>
                                <input type="range" class="w-full" min="{{ $min }}" max="{{ $max }}" :value="current.style.{{ $key }} ?? {{ $default }}" @input="current.style.{{ $key }} = +$event.target.value"></label>
                        @endforeach
                        @foreach(['background' => 'Hintergrundfarbe', 'color' => 'Textfarbe'] as $key => $label)
                            <label class="mb-2 block"><span class="label">{{ __($label) }}</span><span class="flex gap-2"><input type="color" class="input" :value="current.style.{{ $key }} || '#111826'" @change="current.style.{{ $key }} = $event.target.value"><button type="button" class="btn btn-sm" @click="delete current.style.{{ $key }}">{{ __('Standard') }}</button></span></label>
                        @endforeach
                        @foreach(['shadow' => ['Schatten', ['' => 'Theme', 'none' => 'Keiner', 'soft' => 'Weich', 'strong' => 'Stark', 'glow' => 'Leuchten']], 'animation' => ['Animation', ['none' => 'Keine', 'fade' => 'Einblenden', 'rise' => 'Aufsteigen', 'zoom' => 'Zoom', 'slide' => 'Gleiten']], 'device' => ['Sichtbar auf', ['all' => 'Allen Geräten', 'desktop' => 'Nur Desktop', 'mobile' => 'Nur Smartphone']]] as $key => [$label, $options])
                            <label class="mb-2 block"><span class="label">{{ __($label) }}</span><select class="input" @change="current.style.{{ $key }} = $event.target.value">
                                @foreach($options as $value => $text)<option value="{{ $value }}" :selected="(current.style.{{ $key }} ?? '{{ array_key_first($options) }}') === '{{ $value }}'">{{ __($text) }}</option>@endforeach
                            </select></label>
                        @endforeach
                    </div>
                </template>
            </div>

            <div x-show="tab === 'page'" x-cloak>
                <label class="mb-2 block"><span class="label">{{ __('Layout') }}</span><select class="input" x-model="design.layout"><option value="flow">{{ __('Raster (12 Spalten)') }}</option><option value="free">{{ __('Freie Positionierung') }}</option></select></label>
                <label class="mb-2 block"><span class="label">{{ __('Seitenbreite (px)') }}</span><input type="number" class="input" min="360" max="1400" x-model.number.lazy="design.width"></label>
                <label class="mb-2 block"><span class="label">{{ __('Abstand zwischen Blöcken') }}</span><input type="number" class="input" min="0" max="64" x-model.number.lazy="design.gap"></label>
                <label class="mb-2 block" x-show="design.layout === 'free'"><span class="label">{{ __('Höhe der Fläche (px)') }}</span><input type="number" class="input" min="400" max="6000" x-model.number.lazy="design.height"></label>
                @foreach(['background' => 'Hintergrund oben', 'background2' => 'Hintergrund unten'] as $key => $label)
                    <label class="mb-2 block"><span class="label">{{ __($label) }}</span><span class="flex gap-2"><input type="color" class="input" :value="design.{{ $key }} || '#070b12'" @change="design.{{ $key }} = $event.target.value"><button type="button" class="btn btn-sm" @click="delete design.{{ $key }}">{{ __('Standard') }}</button></span></label>
                @endforeach
                <label class="mb-2 block"><span class="label">{{ __('Hintergrundbild') }}</span><select class="input" x-model="design.background_image"><option value="">–</option><template x-for="m in media.filter(m => m.mime.startsWith('image/'))" :key="m.uuid"><option :value="m.uuid" x-text="m.name" :selected="m.uuid === design.background_image"></option></template></select></label>
                <h2 class="mb-2 mt-4">{{ __('Versionen') }}</h2>
                @forelse($versions as $version)
                    <form method="post" action="/profiles/{{ $profile->id }}/versions/{{ $version->id }}" class="mb-1 flex items-center gap-2 text-xs" data-confirm="{{ __('Entwurf mit dieser Version überschreiben?') }}">@csrf
                        <span class="flex-1">v{{ $version->number }} · {{ dt($version->created_at) }} · {{ $version->user?->name }}</span><button class="btn btn-sm">{{ __('Wiederherstellen') }}</button>
                    </form>
                @empty
                    <p class="text-xs text-muted">{{ __('Versionen entstehen beim Veröffentlichen.') }}</p>
                @endforelse
                <form method="post" action="/profiles/{{ $profile->id }}/template" class="mt-3 flex gap-2">@csrf<input name="name" class="input" required placeholder="{{ __('Als Vorlage speichern') }}" aria-label="{{ __('Name der Vorlage') }}"><button class="btn btn-sm" aria-label="{{ __('Speichern') }}"><i class="bx bx-save"></i></button></form>
            </div>

            <div x-show="tab === 'settings'" x-cloak>
                <form method="post" action="/profiles/{{ $profile->id }}">@csrf @method('PUT')
                    <x-field name="title" :label="__('Titel')" :value="$profile->title" required />
                    <x-field name="slug" :label="$profile->namespace ? __('Adresse nach :prefix', ['prefix' => '/'.$profile->organization->slug.'/']) : __('Adresse')" :value="$profile->slug" required />
                    <x-field name="kind" type="select" :label="__('Art')" :value="$profile->kind" :options="array_map('__', config('platform.kinds'))" />
                    <x-field name="theme_id" type="select" :label="__('Theme (wirkt beim nächsten Veröffentlichen)')" :value="$profile->theme_id" :options="['' => __('Standard')] + $themes->pluck('name', 'id')->all()" />
                    <x-field name="visibility" type="select" :label="__('Sichtbarkeit')" :value="$profile->visibility" :options="['public' => __('Öffentlich'), 'unlisted' => __('Nicht gelistet'), 'private' => __('Privat (nur Team)'), 'password' => __('Passwortgeschützt')]" />
                    <x-field name="password" type="password" :label="__('Neues Seitenpasswort')" autocomplete="new-password" />
                    <x-field name="visible_from" type="datetime-local" :label="__('Sichtbar ab (UTC)')" :value="$profile->visible_from?->format('Y-m-d\TH:i')" />
                    <x-field name="visible_until" type="datetime-local" :label="__('Sichtbar bis (UTC)')" :value="$profile->visible_until?->format('Y-m-d\TH:i')" />
                    <h2 class="mb-2">SEO</h2>
                    <x-field name="seo[title]" :label="__('Meta-Titel')" :value="$profile->seo['title'] ?? ''" />
                    <x-field name="seo[description]" type="textarea" :label="__('Meta-Beschreibung')" :value="$profile->seo['description'] ?? ''" />
                    <x-field name="seo[canonical]" type="url" :label="__('Canonical URL')" :value="$profile->seo['canonical'] ?? ''" />
                    <label class="mb-3 block"><span class="label">{{ __('Vorschaubild') }}</span><select class="input" name="seo[image]"><option value="">–</option>@foreach($media->filter(fn ($m) => str_starts_with($m['mime'], 'image/')) as $m)<option value="{{ $m['uuid'] }}" @selected(($profile->seo['image'] ?? '') === $m['uuid'])>{{ $m['name'] }}</option>@endforeach</select></label>
                    <x-field name="seo[noindex]" type="checkbox" :label="__('Nicht indexieren')" :value="$profile->seo['noindex'] ?? false" />
                    <button class="btn btn-primary w-full">{{ __('Speichern') }}</button>
                </form>
            </div>
        </section>
    </div>
</div>
</x-layout>
