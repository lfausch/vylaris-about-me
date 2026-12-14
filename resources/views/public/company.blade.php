<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $company->name }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($settings['description'], 160) }}">
    <meta name="robots" content="{{ $pending ? 'noindex, nofollow' : 'index, follow' }}">
    <link rel="canonical" href="{{ url($company->slug) }}">
    <meta property="og:title" content="{{ $company->name }}"><meta property="og:url" content="{{ url($company->slug) }}">
    @if($settings['logo'])<meta property="og:image" content="{{ route('media.show', $settings['logo']) }}">@endif
    @if(! empty($brand['favicon']))<link rel="icon" href="{{ asset('storage/'.$brand['favicon']) }}">@endif
    @vite(['resources/css/public.css', 'resources/js/public.js'])
    @include('partials.theme', ['theme' => $theme, 'design' => []])
</head>
<body class="font-{{ $theme['font'] }} card-{{ $theme['card'] }} btn-{{ $theme['button'] }} shadow-{{ $theme['shadow'] }}">
@if($pending)<span class="badge-preview">{{ __('Noch nicht öffentlich') }}</span>@endif
<main class="wrap" style="max-width: 752px">
    @if(session('status'))<p class="card center" role="status">{{ session('status') }}</p>@endif
    <div class="grid" style="--gap: 16px">
        <section class="cell" style="--span: 12; --mspan: 12"><div class="card center">
            @if($settings['logo'])<img class="avatar" src="{{ route('media.show', $settings['logo']) }}" alt="{{ $company->name }}" style="object-fit: contain">@endif
            <h1>{{ $company->name }} @if($company->domain_verified_at)<i class="bx bxs-badge-check" style="color:var(--t-primary)" title="{{ __('Domain bestätigt: :domain', ['domain' => $company->email_domain]) }}"></i>@endif</h1>
            @if($company->domain_verified_at)<p class="muted">{{ __('Domain bestätigt: :domain', ['domain' => $company->email_domain]) }}</p>@endif
            @if($settings['description'])<p style="white-space:pre-line">{{ $settings['description'] }}</p>@endif
            @if($settings['address'])<p class="muted" style="white-space:pre-line">{{ $settings['address'] }}</p>@endif
            @if($settings['website'])<a class="btn" href="{{ $settings['website'] }}" rel="noopener" target="_blank"><i class="bx bx-globe"></i> {{ parse_url($settings['website'], PHP_URL_HOST) }}</a>@endif
            @if($settings['email'])<a class="btn" href="mailto:{{ $settings['email'] }}"><i class="bx bx-envelope"></i> {{ $settings['email'] }}</a>@endif
            @if($settings['phone'])<a class="btn" href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}"><i class="bx bx-phone"></i> {{ $settings['phone'] }}</a>@endif
        </div></section>
        @if($links)
            <section class="cell" style="--span: 12; --mspan: 12"><div class="card">
                @foreach($links as $link)
                    <a class="btn" href="{{ $link['url'] }}" rel="noopener nofollow" target="_blank">@if($link['icon'])<i class="bx {{ $link['icon'] }}"></i>@endif<span>{{ $link['title'] ?: $link['url'] }}@if($link['description'])<small>{{ $link['description'] }}</small>@endif</span></a>
                @endforeach
            </div></section>
        @endif
        @if($team->isNotEmpty())
            <section class="cell" style="--span: 12; --mspan: 12"><div class="card">
                <h2 class="center">{{ $company->isClub() ? __('Mitglieder') : __('Team') }}</h2>
                <div class="team">
                    @foreach($team as $person)
                        <a href="/{{ $company->slug }}/{{ $person['slug'] }}">
                            @if($person['avatar'])<img src="{{ route('media.show', $person['avatar']) }}?thumb=1" alt="">@else<i class="bx bx-user"></i>@endif
                            <b>{{ $person['name'] }}</b>@if($person['title'])<small class="muted" style="display:block">{{ $person['title'] }}</small>@endif
                        </a>
                    @endforeach
                </div>
            </div></section>
        @endif
    </div>
    <footer>
        @if($brand['footer'])<p>{{ $brand['footer'] }}</p>@endif
        <p>{{ __('Erstellt mit :name', ['name' => $brand['name']]) }}</p>
        <a href="/legal/imprint">{{ __('Impressum') }}</a><a href="/legal/privacy">{{ __('Datenschutz') }}</a><a href="/{{ $company->slug }}/report">{{ __('Melden') }}</a>
    </footer>
</main>
</body>
</html>
