<x-layout :title="__($organization->is_personal ? 'Meine Seiten' : 'Seiten')">
    <div x-data="{ open: {{ $errors->any() || $profiles->total() === 0 || request()->boolean('new') ? 'true' : 'false' }} }">
        <button type="button" class="btn btn-primary mb-4" @click="open = !open"><i class="bx bx-plus"></i> {{ __('Neue Seite') }}</button>
        <form method="post" action="/profiles" class="card mb-4 grid gap-x-3 sm:grid-cols-2" x-show="open" x-cloak x-transition>@csrf
            <x-field name="title" :label="__('Titel')" required />
            <x-field name="slug" :label="__('Adresse (:url…)', ['url' => url('/').'/'])" required pattern="[a-z0-9][a-z0-9\-]+[a-z0-9]" />
            <x-field name="kind" type="select" :label="__('Art')" :options="array_map('__', config('platform.kinds'))" />
            <x-field name="template" type="select" :label="__('Vorlage')" :options="['' => __('Leer')] + $templates->pluck('name', 'id')->all()" />
            <div class="sm:col-span-2"><button class="btn btn-primary">{{ __('Erstellen') }}</button></div>
        </form>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($profiles as $profile)
            <article class="card card-hover">
                <div class="mb-1 flex items-start justify-between gap-2"><h2 class="truncate">{{ $profile->title }}</h2><span class="badge {{ $profile->published_version_id ? 'badge-on' : '' }}">{{ $profile->suspended_at ? __('Gesperrt') : ($profile->published_version_id ? __('Live') : __('Entwurf')) }}</span></div>
                <p class="mb-4 text-sm text-muted">/{{ $profile->path() }} · {{ __(config("platform.kinds.$profile->kind")) }}</p>
                <div class="flex gap-2">
                    <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/share" aria-label="{{ __('Teilen') }}"><i class="bx bx-qr"></i></a>
                    <a class="btn btn-sm btn-primary" href="/profiles/{{ $profile->id }}/edit"><i class="bx bx-edit"></i> {{ __('Bearbeiten') }}</a>
                    @if($profile->published_version_id)<a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Öffnen') }}</a>@endif
                    <span class="ml-auto"><x-delete :action="'/profiles/'.$profile->id" /></span>
                </div>
            </article>
        @endforeach
    </div>
    <div class="mt-4">{{ $profiles->links() }}</div>
</x-layout>
