<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}">
    <meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow' }}">
    <link rel="canonical" href="{{ $meta['canonical'] }}">
    <meta property="og:type" content="profile"><meta property="og:title" content="{{ $meta['title'] }}">
    <meta property="og:description" content="{{ $meta['description'] }}"><meta property="og:url" content="{{ $meta['canonical'] }}">
    @if($meta['image'])<meta property="og:image" content="{{ $meta['image'] }}"><meta name="twitter:card" content="summary_large_image">@else<meta name="twitter:card" content="summary">@endif
    @if(! $noindex)
        <script type="application/ld+json" nonce="{{ csp_nonce() }}">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'name' => $meta['title'], 'url' => $meta['canonical'], 'description' => $meta['description']], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @if(! empty($brand['favicon']))<link rel="icon" href="{{ asset('storage/'.$brand['favicon']) }}">@endif
    @vite(['resources/css/public.css', 'resources/js/public.js'])
    @include('partials.theme', ['theme' => $theme, 'design' => $design])
</head>
<body class="font-{{ $theme['font'] }} card-{{ $theme['card'] }} btn-{{ $theme['button'] }} shadow-{{ $theme['shadow'] }} pattern-{{ $theme['pattern'] }} links-{{ $design['links'] ?? 'list' }} corners-{{ $design['corners'] ?? 'theme' }} {{ ! empty($design['ring']) ? 'ring' : '' }}" data-effect="{{ $design['effect'] ?? 'none' }}" data-slug="{{ $preview ? '' : $profile->path() }}">
@if($preview)<span class="badge-preview">{{ __('Vorschau') }}</span>@endif
@if($pending)<span class="badge-preview">{{ __('Noch nicht öffentlich') }}</span>@endif
<main class="wrap" style="max-width: {{ (int) $design['width'] + 32 }}px">
    @if(session('status'))<p class="card center" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="card center" role="alert">{{ $errors->first() }}</p>@endif
    <div class="grid {{ $design['layout'] === 'free' ? 'free' : '' }}" style="--gap: {{ (int) ($design['gap'] ?? 16) }}px; {{ $design['layout'] === 'free' ? 'height:'.(int) $design['height'].'px' : '' }}">
        @foreach($components as $c)
            @php
                $s = $c['style'] ?: [];
                $view = 'public.components.'.$c['type'];
                $inner = view()->exists($view) ? view($view, ['c' => $c['config'], 'uid' => $c['uid'], 'extra' => $c['extra'], 'profile' => $profile, 'preview' => $preview, 'theme' => $theme])->render() : '';
                $empty = trim(strip_tags($inner)) === '' && ! preg_match('/<(img|iframe|form|a|video|audio)[\s>]/', $inner);
            @endphp
            @continue($empty && ! $preview)
            <section @if($preview) data-block="{{ $c['uid'] }}" @endif class="cell d-{{ $s['device'] ?? 'all' }}" data-animation="{{ $s['animation'] ?? 'none' }}"
                style="--span: {{ $s['span'] ?? 12 }}; --mspan: {{ $s['mobile_span'] ?? 12 }}; --x: {{ $s['x'] ?? 0 }}%; --y: {{ $s['y'] ?? 0 }}px; --w: {{ $s['w'] ?? 100 }}%; {{ isset($s['margin']) ? 'margin-top:'.$s['margin'].'px' : '' }}">
                <div class="card {{ isset($s['shadow']) ? 'sh-'.$s['shadow'] : '' }}" style="@if(isset($s['padding']))padding:{{ $s['padding'] }}px;@endif @if(isset($s['radius']))border-radius:{{ $s['radius'] }}px;@endif @if(!empty($s['border']))border:{{ $s['border'] }}px solid var(--t-primary);@endif @if(isset($s['size']))font-size:{{ $s['size'] }}px;@endif @if(isset($s['background']))background:{{ $s['background'] }};@endif @if(isset($s['color']))color:{{ $s['color'] }};--t-text:{{ $s['color'] }};@endif">
                    @if($empty)<p class="muted center">{{ __('Leerer Block') }}: {{ __(config("components.{$c['type']}.label")) }}</p>@else{!! $inner !!}@endif
                </div>
            </section>
        @endforeach
    </div>
    <footer>
        @if($brand['footer'])<p>{{ $brand['footer'] }}</p>@endif
        @unless($hidePlatform)<p>{{ __('Erstellt mit :name', ['name' => $brand['name']]) }}</p>@endunless
        <a href="/legal/imprint">{{ __('Impressum') }}</a><a href="/legal/privacy">{{ __('Datenschutz') }}</a><a href="/{{ $profile->path() }}/report">{{ __('Melden') }}</a>
    </footer>
</main>
@unless($preview)@include('partials.consent')@endunless
</body>
</html>
