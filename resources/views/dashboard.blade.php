<x-layout :title="__('Übersicht')">
    @if($profiles->isEmpty() && $canCreate)
        <form method="post" action="/profiles" class="card mx-auto max-w-lg">@csrf<input type="hidden" name="kind" value="personal">
            <h2 class="mb-1">{{ __('Erstelle deine Seite') }}</h2>
            <p class="mb-3 text-sm text-muted">{{ __('Zwei Angaben genügen. Alles andere kannst du später ergänzen.') }}</p>
            <x-field name="title" :label="__('Dein Name')" :value="auth()->user()->name" required />
            <x-field name="slug" :label="__('Adresse (:url…)', ['url' => url('/').'/'])" :value="\Illuminate\Support\Str::slug(auth()->user()->name)" required pattern="[a-z0-9][a-z0-9\-]+[a-z0-9]" />
            <button class="btn btn-primary">{{ __('Seite erstellen') }}</button>
        </form>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($profiles as $profile)
                <article class="card card-hover">
                    <div class="mb-1 flex items-start justify-between gap-2"><h2 class="truncate">{{ $profile->title }}</h2><span class="badge {{ $profile->published_version_id ? 'badge-on' : '' }}">{{ $profile->published_version_id ? __('Live') : __('Entwurf') }}</span></div>
                    <p class="mb-3 truncate text-sm text-muted">/{{ $profile->path() }}</p>
                    <div class="flex flex-wrap gap-2">
                        @if($canCreate)<a class="btn btn-sm btn-primary" href="/profiles/{{ $profile->id }}/edit"><i class="bx bx-edit"></i> {{ __('Bearbeiten') }}</a>@endif
                        @if($profile->published_version_id)<a class="btn btn-sm" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Ansehen') }}</a>@endif
                        <a class="btn btn-sm" href="/profiles/{{ $profile->id }}/share"><i class="bx bx-qr"></i> {{ __('Teilen') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    @if($report && $report['views'] > 0)
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            @foreach(['views' => 'Aufrufe', 'visitors' => 'Besucher', 'clicks' => 'Klicks'] as $key => $label)
                <div class="card"><div class="label">{{ __($label) }} · 14 {{ __('Tage') }}</div><div class="text-3xl font-semibold">{{ $report[$key] }}</div></div>
            @endforeach
        </div>
        <div class="card mt-4"><x-chart :days="$report['days']" /></div>
    @endif
    @if($submissions->isNotEmpty())
        <div class="card mt-4">
            <h2 class="mb-3">{{ __('Neue Anfragen') }}</h2>
            @foreach($submissions as $s)
                <a class="nav-link justify-between" href="/inbox"><span class="truncate">{{ $s->data['name'] }} · {{ $s->profile->title }}</span><span class="text-xs">{{ dt($s->created_at) }}</span></a>
            @endforeach
        </div>
    @endif
</x-layout>
