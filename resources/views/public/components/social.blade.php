<div class="socials">
    @foreach($c['items'] as $i => $item)
        @if($item['url'])
            @php $icon = $item['platform'] === 'custom' ? 'bx-link' : 'bxl-'.$item['platform']; $name = $item['label'] ?: ucfirst(str_replace('-alt', '', $item['platform'])); @endphp
            <a href="{{ $preview ? $item['url'] : route('click', [$profile->path(), $uid, $i]) }}" target="_blank" rel="noopener me" aria-label="{{ $name }}" title="{{ $name }}"><i class="bx {{ $icon }}"></i></a>
        @endif
    @endforeach
</div>
