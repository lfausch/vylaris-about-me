<x-layout :title="$page->exists ? $page->title : __('Neuer Inhalt')">
    <x-slot:actions>@if($page->exists)<a class="btn btn-sm" href="/content/{{ $page->id }}/preview" target="_blank" rel="noopener"><i class="bx bx-show"></i> {{ __('Vorschau') }}</a><x-delete :action="'/content/'.$page->id" :label="__('Löschen')" />@endif</x-slot:actions>
    <form method="post" action="/content{{ $page->exists ? '/'.$page->id : '' }}" class="grid gap-4 lg:grid-cols-[1fr_22rem]">@csrf @if($page->exists) @method('PUT') @endif
        <div class="card">
            <x-field name="title" :label="__('Titel')" :value="$page->title" required />
            <x-field name="slug" :label="__('Adresse (Startseite: home)')" :value="$page->slug" />
            <x-field name="excerpt" type="textarea" :label="__('Kurztext')" :value="$page->excerpt" rows="2" />
            <x-field name="body" type="textarea" :label="__('Inhalt (Markdown, Bilder: ![Text](/media/ID))')" :value="$page->body" rows="20" class="font-mono" />
        </div>
        <div>
            <div class="card mb-4">
                <x-field name="type" type="select" :label="__('Typ')" :value="$page->type" :options="['page' => __('Seite'), 'post' => __('Beitrag'), 'landing' => __('Landingpage')]" />
                <x-field name="locale" type="select" :label="__('Sprache')" :value="$page->locale" :options="config('platform.locales')" />
                <x-field name="status" type="select" :label="__('Status')" :value="$page->status" :options="['draft' => __('draft'), 'published' => __('published'), 'archived' => __('archived')]" />
                <x-field name="publish_at" type="datetime-local" :label="__('Veröffentlichen ab (UTC)')" :value="$page->publish_at?->format('Y-m-d\TH:i')" />
                <x-field name="categories" :label="__('Kategorien (kommagetrennt)')" :value="$categories" />
                <x-field name="tags" :label="__('Tags (kommagetrennt)')" :value="$tags" />
                <x-field name="media_id" type="select" :label="__('Titelbild')" :value="$page->media_id" :options="['' => '–'] + $media->pluck('name', 'id')->all()" />
                @if($media->isNotEmpty())<details class="mb-3 text-xs text-muted"><summary>{{ __('Bild-IDs für den Text') }}</summary>@foreach($media->take(40) as $m)<div class="select-all">/media/{{ $m->uuid }} – {{ $m->name }}</div>@endforeach</details>@endif
                <x-field name="theme_id" type="select" :label="__('Theme')" :value="$page->theme_id" :options="['' => __('Standard')] + $themes->pluck('name', 'id')->all()" />
                <button class="btn btn-primary w-full">{{ __('Speichern') }}</button>
            </div>
            <div class="card">
                <h2 class="mb-2">SEO</h2>
                <x-field name="seo[title]" :label="__('Meta-Titel')" :value="$page->seo['title'] ?? ''" />
                <x-field name="seo[description]" type="textarea" :label="__('Meta-Beschreibung')" :value="$page->seo['description'] ?? ''" />
                <x-field name="seo[canonical]" type="url" :label="__('Canonical URL')" :value="$page->seo['canonical'] ?? ''" />
                <x-field name="seo[noindex]" type="checkbox" :label="__('Nicht indexieren')" :value="$page->seo['noindex'] ?? false" />
                @foreach($hints as $hint)<div class="text-xs"><i class="bx {{ $hint['ok'] ? 'bx-check text-primary' : 'bx-info-circle text-amber-400' }}"></i> {{ $hint['text'] }}</div>@endforeach
            </div>
        </div>
    </form>
    @if($page->exists && $page->versions->isNotEmpty())
        <div class="card mt-4"><h2 class="mb-2">{{ __('Versionen') }}</h2>
            @foreach($page->versions->take(20) as $version)
                <form method="post" action="/content/{{ $page->id }}/versions/{{ $version->id }}" class="mb-1 flex items-center gap-2 text-sm">@csrf<span class="flex-1">{{ dt($version->created_at) }} · {{ $version->title }}</span><button class="btn btn-sm">{{ __('Wiederherstellen') }}</button></form>
            @endforeach
        </div>
    @endif
</x-layout>
