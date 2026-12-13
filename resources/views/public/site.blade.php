<!DOCTYPE html>
<html lang="{{ $page?->locale ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page?->seo['title'] ?? $page?->title ?? __('Blog').' · '.$org->name }}</title>
    <meta name="description" content="{{ $page?->seo['description'] ?? $page?->excerpt }}">
    <meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow' }}">
    @if($page)<link rel="canonical" href="{{ $page->seo['canonical'] ?? url('site/'.$org->slug.'/'.$page->slug) }}"><meta property="og:title" content="{{ $page->title }}"><meta property="og:description" content="{{ $page->excerpt }}">@endif
    @vite(['resources/css/public.css'])
    @include('partials.theme', ['theme' => $theme, 'design' => []])
</head>
<body class="font-{{ $theme['font'] }} card-{{ $theme['card'] }} btn-{{ $theme['button'] }} shadow-{{ $theme['shadow'] }}">
@if($preview)<span class="badge-preview">{{ __('Vorschau') }}</span>@endif
<nav class="site nav-{{ $theme['nav'] }}" aria-label="{{ __('Navigation') }}">
    <a href="/site/{{ $org->slug }}"><b>{{ $org->name }}</b></a>
    @foreach($navigation as $item)<a href="{{ $item->url }}">{{ $item->label }}</a>@endforeach
</nav>
<main class="wrap" style="max-width: {{ $page?->type === 'landing' ? 1100 : 760 }}px">
    @if($page)
        <article class="card">
            @if($page->media)<img src="{{ route('media.show', $page->media->uuid) }}" alt="{{ $page->media->alt }}">@endif
            <h1>{{ $page->title }}</h1>
            @if($page->type === 'post')<p class="muted">{{ $page->author?->name }} · {{ dt($page->publish_at ?? $page->created_at, false) }}</p>@endif
            {!! $html !!}
            @foreach($page->terms as $term)<a href="/site/{{ $org->slug }}/blog?term={{ $term->slug }}">#{{ $term->name }}</a> @endforeach
        </article>
    @else
        <h1>{{ __('Blog') }}</h1>
        @forelse($posts as $post)
            <article class="card" style="margin-bottom:1rem"><h2><a href="/site/{{ $org->slug }}/{{ $post->slug }}">{{ $post->title }}</a></h2><p class="muted">{{ dt($post->publish_at ?? $post->created_at, false) }}</p><p>{{ $post->excerpt }}</p></article>
        @empty
            <p class="muted">{{ __('Noch keine Beiträge.') }}</p>
        @endforelse
        {{ $posts->links() }}
    @endif
    <footer>@if($brand['footer'])<p>{{ $brand['footer'] }}</p>@endif<a href="/legal/imprint">{{ __('Impressum') }}</a><a href="/legal/privacy">{{ __('Datenschutz') }}</a></footer>
</main>
</body>
</html>
