@foreach($c['products'] as $i => $p)
    <div style="margin-bottom:1rem">
        @if($p['image'] && isset($extra[$p['image']]))<img loading="lazy" src="{{ route('media.show', $p['image']) }}" alt="{{ $extra[$p['image']]->alt ?: $p['name'] }}" style="border-radius:var(--t-radius);width:100%">@endif
        <div class="row"><b>{{ $p['name'] }}</b><span>{{ $p['price'] }}</span></div>
        <p class="muted">{{ $p['description'] }}</p>
        @if($p['url'])<a class="btn" href="{{ $preview ? $p['url'] : route('click', [$profile->path(), $uid, $i]) }}" rel="noopener nofollow" target="_blank"><i class="bx bx-cart"></i> {{ $p['button'] ?: __('Kaufen') }}</a>@endif
    </div>
@endforeach
@if($c['donation_url'])
    <p class="center">{{ $c['donation_text'] }}</p>
    <a class="btn" href="{{ $preview ? $c['donation_url'] : route('click', [$profile->path(), $uid, 999]) }}" rel="noopener" target="_blank"><i class="bx bx-donate-heart"></i> {{ __('Spenden') }}</a>
@endif
@if($c['info'])<p style="white-space:pre-line">{{ $c['info'] }}</p>@endif
@if($c['booking'])
    <h2>{{ $c['booking_title'] ?: __('Termin anfragen') }}</h2>
    <form method="post" action="/{{ $profile->path() }}/send/{{ $uid }}">@include('partials.request-form', ['booking' => true])</form>
@endif
