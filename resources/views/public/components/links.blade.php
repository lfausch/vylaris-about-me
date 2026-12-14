@if($c['title'])<h2 class="center">{{ $c['title'] }}</h2>@endif
<div class="linklist">
@foreach($c['items'] as $i => $item)
    @if($item['url'])
        <a class="btn" href="{{ $preview ? $item['url'] : route('click', [$profile->path(), $uid, $i]) }}" rel="noopener nofollow" @if($item['new_tab'] || $preview) target="_blank" @endif>
            @if($item['icon'] && preg_match('/^bx[sl]?-[a-z0-9-]+$/', $item['icon']))<i class="bx {{ $item['icon'] }}"></i>@endif
            <span>{{ $item['title'] ?: $item['url'] }}
                @if($item['description'])<small>{{ $item['description'] }}</small>@endif
                @if($c['preview'] && ($host = parse_url($item['url'], PHP_URL_HOST)))<small>{{ $host }}</small>@endif
            </span>
        </a>
    @endif
@endforeach
</div>
