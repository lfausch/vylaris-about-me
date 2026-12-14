<x-layout :title="$profile->title">
<x-slot:actions>
    @if(app(\App\Services\ProfileAssistant::class)->targets(auth()->user())->contains('id', $profile->id))<a class="btn btn-sm" href="/assistant?profile={{ $profile->id }}"><i class="bx bx-bot"></i> {{ __('KI-Assistent') }}</a>@endif
    @if($single && $canAdd)<a class="btn btn-sm" href="/profiles?all=1&new=1"><i class="bx bx-plus"></i> {{ __('Weitere Seite') }}</a>@endif
    <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/share"><i class="bx bx-qr"></i> {{ __('Teilen') }}</a>
    <a class="btn btn-sm" href="/design/{{ $profile->id }}"><i class="bx bx-palette"></i> {{ __('Design') }}</a>
    @if($profile->published_version_id)
        <a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Live-Seite') }}</a>
    @else
        <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/preview" target="_blank" rel="noopener"><i class="bx bx-show"></i> {{ __('Vorschau') }}</a>
    @endif
    <form method="post" action="/profiles/{{ $profile->id }}/publish">@csrf<button class="btn btn-sm btn-primary"><i class="bx bx-rocket"></i> {{ __('Veröffentlichen') }}</button></form>
</x-slot:actions>

@php
    $data = [
        'schema' => $schema, 'media' => $media, 'components' => $state['components'], 'design' => $state['design'],
        'saveUrl' => "/profiles/{$profile->id}/draft", 'uploadUrl' => "/profiles/{$profile->id}/upload",
        'unpublished' => $unpublished,
        'options' => array_map('__', [
            'gallery' => 'Raster', 'single' => 'Einzeln', 'carousel' => 'Zum Wischen', 'left' => 'Links', 'center' => 'Mitte', 'right' => 'Rechts',
            'manual' => 'Eigener Wert', 'views' => 'Aufrufe', 'visitors' => 'Besucher', 'clicks' => 'Klicks',
            'countdown' => 'Countdown', 'calendar' => 'Termine', 'poll' => 'Umfrage', 'faq' => 'Fragen und Antworten',
        ]),
    ];
    $about = array_map('__', [
        'header' => 'Bild, Name und ein kurzer Satz', 'links' => 'Buttons zu deinen Adressen', 'social' => 'Symbole deiner Kanäle',
        'media' => 'Bilder, Videos, Musik', 'text' => 'Ein Abschnitt zum Lesen', 'contact' => 'E-Mail, Telefon, Formular',
        'business' => 'Öffnungszeiten und Angebote', 'stats' => 'Zahlen auf einen Blick', 'html' => 'Für Fortgeschrittene',
        'commerce' => 'Produkte, Spenden, Buchungen', 'widget' => 'Countdown, Umfrage, Fragen', 'plugin' => 'Aus installierten Erweiterungen',
    ]);
@endphp

<div x-data="builder({{ Js::from($data) }})" @keydown.window.ctrl.z.prevent="step(-1)" @keydown.window.ctrl.y.prevent="step(1)" @message.window="picked($event)">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex gap-1" role="tablist">
            <button type="button" role="tab" class="btn btn-sm" :class="tab === 'content' && 'btn-primary'" @click="show('content')"><i class="bx bx-layer"></i> {{ __('Inhalte') }}</button>
            <button type="button" role="tab" class="btn btn-sm" :class="tab === 'settings' && 'btn-primary'" @click="show('settings')"><i class="bx bx-cog"></i> {{ __('Einstellungen') }}</button>
        </div>
        <button type="button" class="btn btn-sm" @click="step(-1)" :disabled="index === 0" title="{{ __('Rückgängig') }} (Ctrl+Z)" aria-label="{{ __('Rückgängig') }}"><i class="bx bx-undo"></i></button>
        <button type="button" class="btn btn-sm" @click="step(1)" :disabled="index >= history.length - 1" title="{{ __('Wiederholen') }} (Ctrl+Y)" aria-label="{{ __('Wiederholen') }}"><i class="bx bx-redo"></i></button>
        <span class="ml-auto text-xs text-muted" role="status">
            <span x-show="status === 'saving'" x-cloak><i class="bx bx-loader-alt bx-spin"></i> {{ __('Speichert…') }}</span>
            <span x-show="status === 'dirty'" x-cloak>{{ __('Nicht gespeichert') }}</span>
            <span x-show="status === 'saved' && !unpublished"><i class="bx bx-check"></i> {{ __('Entwurf gespeichert') }}</span>
            <span x-show="status === 'saved' && unpublished" x-cloak class="text-amber-400"><i class="bx bx-info-circle"></i> {{ __('Noch nicht veröffentlichte Änderungen') }}</span>
        </span>
    </div>
    @if(session('published'))
        <div class="card mb-4 !border-primary/60">
            <h2 class="mb-1"><i class="bx bx-party text-primary"></i> {{ __('Deine Seite ist online') }}</h2>
            <code class="mb-3 block break-all select-all">{{ url($profile->path()) }}</code>
            <div class="flex flex-wrap gap-2">
                <x-copy :text="url($profile->path())" :label="__('Adresse kopieren')" />
                <a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Ansehen') }}</a>
                <a class="btn btn-sm btn-primary" href="/profiles/{{ $profile->id }}/share"><i class="bx bx-qr"></i> {{ __('QR-Code und Teilen') }}</a>
            </div>
        </div>
    @elseif(! $profile->published_version_id)
        <div class="card mb-4 !p-3">
            <p class="mb-2 text-sm"><b>{{ __('So wird deine Seite fertig') }}</b></p>
            <div class="flex flex-wrap gap-2">
                @foreach(['avatar' => 'Foto', 'description' => 'Kurze Beschreibung', 'links' => 'Erster Link'] as $key => $label)
                    <button type="button" class="btn btn-sm" @click="guide('{{ $key }}')"><i class="bx" :class="filled('{{ $key }}') ? 'bxs-check-circle text-primary' : 'bx-circle'"></i> {{ __($label) }}</button>
                @endforeach
            </div>
        </div>
    @endif
    <div class="card mb-3 !border-red-400/50 !p-3 text-sm" x-show="error" x-cloak x-text="error" role="alert"></div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0">
            <div x-show="tab === 'content'">
                <div x-show="design.layout === 'free'" x-cloak class="card mb-3 !p-3 text-sm">
                    <p class="mb-2">{{ __('Diese Seite verwendet noch die freie Anordnung. Als Liste lässt sie sich einfacher bearbeiten und passt auf jedes Gerät.') }}</p>
                    <button type="button" class="btn btn-sm btn-primary" @click="design.layout = 'flow'">{{ __('Auf Liste umstellen') }}</button>
                </div>

                <button type="button" class="btn btn-primary mb-3 w-full" @click="adding = !adding" :aria-expanded="adding"><i class="bx" :class="adding ? 'bx-x' : 'bx-plus'"></i> {{ __('Block hinzufügen') }}</button>
                <div x-show="adding" x-cloak x-transition class="mb-3 grid gap-2 sm:grid-cols-2">
                    @foreach($schema as $type => $definition)
                        <button type="button" class="card card-hover flex cursor-pointer items-center gap-3 !p-3 text-left" @click="add('{{ $type }}')">
                            <i class="bx {{ $definition['icon'] }} text-2xl text-primary"></i>
                            <span><b class="block text-sm">{{ $definition['label'] }}</b><span class="text-xs text-muted">{{ $about[$type] ?? '' }}</span></span>
                        </button>
                    @endforeach
                </div>

                <div x-ref="list" class="space-y-2">
                    <template x-for="c in components" :key="c.uid">
                        <article :data-uid="c.uid" :id="'block-' + c.uid" class="card !p-0" :class="open === c.uid && '!border-primary'">
                            <header class="flex items-center gap-2 p-3">
                                <i class="bx bx-grid-vertical cursor-grab touch-none text-xl text-muted" data-handle title="{{ __('Zum Verschieben ziehen') }}"></i>
                                <button type="button" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 text-left" @click="toggle(c.uid)" :aria-expanded="open === c.uid">
                                    <i class="bx text-xl text-primary" :class="schema[c.type]?.icon"></i>
                                    <span class="min-w-0" :class="!c.active && 'opacity-50'">
                                        <b class="block truncate text-sm" x-text="title(c)"></b>
                                        <span class="block truncate text-xs text-muted" x-text="summary(c)"></span>
                                    </span>
                                </button>
                                <button type="button" class="btn btn-sm" @click="c.active = !c.active" :title="c.active ? @js(__('Sichtbar')) : @js(__('Ausgeblendet'))" :aria-label="c.active ? @js(__('Ausblenden')) : @js(__('Einblenden'))"><i class="bx" :class="c.active ? 'bx-show' : 'bx-hide'"></i></button>
                                <button type="button" class="btn btn-sm" @click="toggle(c.uid)" aria-label="{{ __('Bearbeiten') }}"><i class="bx" :class="open === c.uid ? 'bx-chevron-up' : 'bx-chevron-down'"></i></button>
                            </header>

                            <template x-if="open === c.uid">
                                <div class="border-t border-line p-4">
                                    <template x-for="name in mainFields(c)" :key="c.uid + name">
                                        <div x-data="{ get field() { return schema[c.type].fields[name] } }">
                                            <template x-if="field[0] !== 'list'">@include('partials.editor-field', ['obj' => 'c.config', 'key' => 'name', 'def' => 'field'])</template>
                                            <template x-if="field[0] === 'list'">@include('partials.editor-list')</template>
                                        </div>
                                    </template>
                                    @if($plugins->isNotEmpty())
                                        <p class="mb-3 text-xs text-muted" x-show="c.type === 'plugin'">{{ __('Installationen:') }} {{ $plugins->map(fn ($i) => $i->id.' = '.$i->plugin->name)->implode(', ') }}</p>
                                    @endif

                                    <details class="mb-3" x-show="extraFields(c).length">
                                        <summary class="cursor-pointer text-sm text-muted"><i class="bx bx-dots-horizontal-rounded"></i> {{ __('Weitere Angaben') }}</summary>
                                        <div class="mt-3">
                                            <template x-for="name in extraFields(c)" :key="c.uid + name">
                                                <div x-data="{ get field() { return schema[c.type].fields[name] } }">
                                                    <template x-if="field[0] !== 'list'">@include('partials.editor-field', ['obj' => 'c.config', 'key' => 'name', 'def' => 'field'])</template>
                                                    <template x-if="field[0] === 'list'">@include('partials.editor-list')</template>
                                                </div>
                                            </template>
                                        </div>
                                    </details>

                                    <details class="mb-3">
                                        <summary class="cursor-pointer text-sm text-muted"><i class="bx bx-slider"></i> {{ __('Darstellung') }}</summary>
                                        <div class="mt-3 space-y-3">
                                            @foreach([
                                                'span' => ['Breite am Computer', [12 => 'Ganz', 6 => 'Halb', 4 => 'Drittel'], 12],
                                                'device' => ['Sichtbar auf', ['all' => 'Allen Geräten', 'desktop' => 'Nur Desktop', 'mobile' => 'Nur Smartphone'], 'all'],
                                                'animation' => ['Animation beim Erscheinen', ['none' => 'Keine', 'fade' => 'Einblenden', 'rise' => 'Aufsteigen', 'zoom' => 'Zoom', 'slide' => 'Gleiten'], 'none'],
                                            ] as $key => [$label, $options, $default])
                                                <div><span class="label">{{ __($label) }}</span><div class="flex flex-wrap gap-1">
                                                    @foreach($options as $value => $text)
                                                        <button type="button" class="btn btn-sm" :class="(c.style.{{ $key }} ?? {{ Js::from($default) }}) == {{ Js::from($value) }} && 'btn-primary'" @click="c.style.{{ $key }} = {{ Js::from($value) }}">{{ __($text) }}</button>
                                                    @endforeach
                                                </div></div>
                                            @endforeach
                                            <div class="flex flex-wrap gap-4">
                                                @foreach(['background' => 'Hintergrundfarbe', 'color' => 'Textfarbe'] as $key => $label)
                                                    <label><span class="label">{{ __($label) }}</span><span class="flex gap-1">
                                                        <input type="color" class="input !h-9 !w-14 !p-1" :value="c.style.{{ $key }} || '#111826'" @input="c.style.{{ $key }} = $event.target.value">
                                                        <button type="button" class="btn btn-sm" x-show="c.style.{{ $key }}" @click="delete c.style.{{ $key }}" aria-label="{{ __('Standard') }}"><i class="bx bx-reset"></i></button>
                                                    </span></label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </details>

                                    <div class="flex gap-2 border-t border-line pt-3">
                                        <button type="button" class="btn btn-sm" @click="duplicate(c)"><i class="bx bx-copy"></i> {{ __('Duplizieren') }}</button>
                                        <button type="button" class="btn btn-sm btn-danger ml-auto" @click="remove(c)"><i class="bx bx-trash"></i> {{ __('Block entfernen') }}</button>
                                    </div>
                                </div>
                            </template>
                        </article>
                    </template>
                </div>
                <p class="card mt-2 text-center text-sm text-muted" x-show="!components.length" x-cloak>{{ __('Noch keine Blöcke. Füge oben den ersten hinzu.') }}</p>
            </div>

            <div x-show="tab === 'settings'" x-cloak class="space-y-4">
                <form method="post" action="/profiles/{{ $profile->id }}#settings" class="card">@csrf @method('PUT')
                    <h2 class="mb-3">{{ __('Seite') }}</h2>
                    <x-field name="title" :label="__('Titel (nur für dich)')" :value="$profile->title" required />
                    <x-field name="slug" :label="$profile->namespace ? __('Adresse nach :prefix', ['prefix' => '/'.$profile->organization->slug.'/']) : __('Adresse')" :value="$profile->slug" required />
                    <x-field name="visibility" type="select" :label="__('Sichtbarkeit')" :value="$profile->visibility" :options="['public' => __('Öffentlich'), 'unlisted' => __('Nicht gelistet'), 'private' => __('Privat (nur Team)'), 'password' => __('Passwortgeschützt')]" />
                    <x-field name="password" type="password" :label="__('Neues Seitenpasswort')" autocomplete="new-password" />
                    <details class="mb-3" @if($errors->hasAny(['kind', 'visible_from', 'visible_until', 'seo.title', 'seo.description', 'seo.canonical'])) open @endif>
                        <summary class="mb-2 cursor-pointer text-sm text-muted">{{ __('Zeitraum, Suchmaschinen und Art') }}</summary>
                        <x-field name="kind" type="select" :label="__('Art')" :value="$profile->kind" :options="array_map('__', config('platform.kinds'))" />
                        <x-field name="visible_from" type="datetime-local" :label="__('Sichtbar ab (UTC)')" :value="$profile->visible_from?->format('Y-m-d\TH:i')" />
                        <x-field name="visible_until" type="datetime-local" :label="__('Sichtbar bis (UTC)')" :value="$profile->visible_until?->format('Y-m-d\TH:i')" />
                        <x-field name="seo[title]" :label="__('Titel in Suchmaschinen')" :value="$profile->seo['title'] ?? ''" />
                        <x-field name="seo[description]" type="textarea" :label="__('Beschreibung in Suchmaschinen')" :value="$profile->seo['description'] ?? ''" />
                        <x-field name="seo[canonical]" type="url" :label="__('Canonical URL')" :value="$profile->seo['canonical'] ?? ''" />
                        <label class="mb-3 block"><span class="label">{{ __('Vorschaubild') }}</span><select class="input" name="seo[image]"><option value="">–</option>@foreach($media->filter(fn ($m) => str_starts_with($m['mime'], 'image/')) as $m)<option value="{{ $m['uuid'] }}" @selected(($profile->seo['image'] ?? '') === $m['uuid'])>{{ $m['name'] }}</option>@endforeach</select></label>
                        <x-field name="seo[noindex]" type="checkbox" :label="__('Nicht in Suchmaschinen anzeigen')" :value="$profile->seo['noindex'] ?? false" />
                    </details>
                    <button class="btn btn-primary">{{ __('Speichern') }}</button>
                </form>

                <section class="card">
                    <h2 class="mb-2">{{ __('Versionen') }}</h2>
                    @forelse($versions as $version)
                        <form method="post" action="/profiles/{{ $profile->id }}/versions/{{ $version->id }}" class="mb-1 flex items-center gap-2 text-xs" data-confirm="{{ __('Entwurf mit dieser Version überschreiben?') }}">@csrf
                            <span class="flex-1">v{{ $version->number }} · {{ dt($version->created_at) }} · {{ $version->user?->name }}</span><button class="btn btn-sm">{{ __('Wiederherstellen') }}</button>
                        </form>
                    @empty
                        <p class="text-xs text-muted">{{ __('Versionen entstehen beim Veröffentlichen.') }}</p>
                    @endforelse
                    <form method="post" action="/profiles/{{ $profile->id }}/template" class="mt-3 flex gap-2">@csrf<input name="name" class="input" required placeholder="{{ __('Als Vorlage speichern') }}" aria-label="{{ __('Name der Vorlage') }}"><button class="btn btn-sm" aria-label="{{ __('Speichern') }}"><i class="bx bx-save"></i></button></form>
                </section>

                @if($profile->published_version_id)
                    <section class="card"><h2 class="mb-2">{{ __('Offline nehmen') }}</h2>
                        <p class="mb-3 text-xs text-muted">{{ __('Die Seite ist danach für niemanden mehr sichtbar. Der Entwurf bleibt erhalten.') }}</p>
                        <x-delete :action="'/profiles/'.$profile->id.'/publish'" :label="__('Zurückziehen')" icon="bx-hide" />
                    </section>
                @endif

                @if($single)
                    <section class="card"><h2 class="mb-2">{{ __('Seite löschen') }}</h2>
                        <p class="mb-3 text-xs text-muted">{{ __('Diese Seite samt allen Inhalten löschen.') }}</p>
                        <x-delete :action="'/profiles/'.$profile->id" :label="__('Seite löschen')" />
                    </section>
                @endif
            </div>
        </div>

        <div>
            @include('partials.device-preview', ['src' => "/profiles/{$profile->id}/preview"])
            <p class="mt-2 hidden text-center text-xs text-muted lg:block">{{ __('Klicke in der Vorschau auf einen Block, um ihn zu bearbeiten.') }}</p>
        </div>
    </div>

    <div x-show="removed" x-cloak x-transition class="fixed bottom-4 left-1/2 z-50 flex -translate-x-1/2 items-center gap-3 rounded-full border border-line bg-panel2 py-2 pl-4 pr-2 text-sm shadow-xl" role="status">
        {{ __('Block entfernt') }}
        <button type="button" class="btn btn-sm btn-primary" @click="restore()"><i class="bx bx-undo"></i> {{ __('Rückgängig') }}</button>
    </div>
</div>
</x-layout>
