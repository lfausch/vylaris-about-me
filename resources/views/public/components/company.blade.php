<div class="company">
    @if($c['logo'])<img src="{{ route('media.show', $c['logo']) }}" alt="">@endif
    <div>
        <a href="/{{ $c['slug'] }}"><b>{{ $c['name'] }}</b></a>
        @if($c['address'])<small>{{ $c['address'] }}</small>@endif
        @if($c['website'])<small><a href="{{ $c['website'] }}" rel="noopener" target="_blank">{{ parse_url($c['website'], PHP_URL_HOST) }}</a></small>@endif
    </div>
</div>
