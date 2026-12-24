<x-layout :title="__('Medienbibliothek')">
    <p class="mb-3 text-sm text-muted">{{ __(':used MB von :quota belegt', ['used' => $used, 'quota' => $quota === null ? '∞' : $quota.' MB']) }}</p>
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="post" action="/library" enctype="multipart/form-data" class="card">@csrf
            <x-field name="files[]" type="file" :label="__('Dateien (max. 50 MB je Datei)')" multiple required />
            <x-field name="folder" :label="__('Ordner')" list="folders" />
            <datalist id="folders">@foreach($folders as $folder)<option value="{{ $folder }}">@endforeach</datalist>
            <button class="btn btn-primary"><i class="bx bx-upload"></i> {{ __('Hochladen') }}</button>
        </form>
        <form method="get" class="card">
            <x-field name="q" :label="__('Suche')" :value="request('q')" />
            <div class="grid grid-cols-2 gap-2">
                <x-field name="type" type="select" :label="__('Typ')" :value="request('type')" :options="['' => __('Alle'), 'image' => __('Bilder'), 'video' => __('Videos'), 'audio' => __('Audio'), 'application' => 'PDF', 'text' => __('Text')]" />
                <x-field name="folder" type="select" :label="__('Ordner')" :value="request('folder')" :options="['' => __('Alle')] + $folders->combine($folders)->all()" />
            </div>
            <x-field name="trash" type="checkbox" :label="__('Papierkorb anzeigen')" :value="request('trash')" />
            <button class="btn">{{ __('Filtern') }}</button>
        </form>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @forelse($media as $item)
            <div class="card card-hover !p-3" x-data="{ open: false }">
                <div class="mb-2 grid h-32 place-items-center overflow-hidden rounded-xl bg-panel2">
                    @if($item->isImage() && ! $item->trashed())<img src="{{ $item->url(true) }}" alt="{{ $item->alt }}" class="h-32 w-full object-cover" loading="lazy">@else<i class="bx bx-file text-4xl text-muted"></i>@endif
                </div>
                <div class="truncate text-sm" title="{{ $item->name }}">{{ $item->name }}</div>
                <div class="mb-2 text-xs text-muted">{{ \Illuminate\Support\Number::fileSize($item->size) }} · v{{ $item->version }} {{ $item->width ? "· {$item->width}×{$item->height}" : '' }}</div>
                <div class="flex gap-1">
                    @if($item->trashed())
                        <form method="post" action="/library/{{ $item->id }}/restore">@csrf<button class="btn btn-sm">{{ __('Wiederherstellen') }}</button></form>
                    @else
                        <button type="button" class="btn btn-sm" @click="open = !open" aria-label="{{ __('Bearbeiten') }}"><i class="bx bx-edit"></i></button>
                        <a class="btn btn-sm" href="{{ $item->url() }}" target="_blank" rel="noopener" aria-label="{{ __('Öffnen') }}"><i class="bx bx-show"></i></a>
                    @endif
                    <span class="ml-auto"><x-delete :action="'/library/'.$item->id" /></span>
                </div>
                @unless($item->trashed())
                    <div x-show="open" x-cloak x-transition class="mt-3">
                        <form method="post" action="/library/{{ $item->id }}">@csrf @method('PUT')
                            <x-field name="name" :label="__('Name')" :value="$item->name" /><x-field name="alt" :label="__('Alternativtext')" :value="$item->alt" />
                            <x-field name="folder" :label="__('Ordner')" :value="$item->folder" /><x-field name="category" :label="__('Kategorie')" :value="$item->category" />
                            <button class="btn btn-sm btn-primary">{{ __('Speichern') }}</button>
                        </form>
                        <form method="post" action="/library/{{ $item->id }}/replace" enctype="multipart/form-data" class="mt-3">@csrf
                            <x-field name="file" type="file" :label="__('Neue Version hochladen')" required /><button class="btn btn-sm">{{ __('Ersetzen') }}</button>
                        </form>
                    </div>
                @endunless
            </div>
        @empty
            <x-empty class="card sm:col-span-full" icon="bx-image" :title="__('Keine Dateien gefunden')">{{ __('Hochgeladene Bilder und Dateien erscheinen hier. Wenn du filterst, passe den Filter an.') }}</x-empty>
        @endforelse
    </div>
    <div class="mt-4">{{ $media->links() }}</div>
</x-layout>
