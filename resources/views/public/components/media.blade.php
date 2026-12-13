<div class="{{ ['gallery' => 'gallery', 'carousel' => 'carousel', 'single' => ''][$c['layout']] }}">
    @foreach($c['items'] as $item)
        @if($m = $extra[$item['media']] ?? null)
            <figure>
                @if(str_starts_with($m->mime, 'image/'))<img loading="lazy" src="{{ route('media.show', [$m->uuid, 'thumb' => $c['layout'] === 'gallery' && $m->thumb_path ? 1 : null]) }}" alt="{{ $m->alt ?: $item['caption'] }}">
                @elseif(str_starts_with($m->mime, 'video/'))<video controls preload="metadata" src="{{ route('media.show', $m->uuid) }}"></video>
                @elseif(str_starts_with($m->mime, 'audio/'))<audio controls preload="none" src="{{ route('media.show', $m->uuid) }}"></audio>
                @else<a class="btn" href="{{ route('media.show', $m->uuid) }}"><i class="bx bx-file"></i> {{ $m->name }}</a>@endif
                @if($item['caption'])<figcaption>{{ $item['caption'] }}</figcaption>@endif
            </figure>
        @endif
    @endforeach
</div>
@if($c['embed'])
    @php
        $embed = null;
        if (preg_match('#(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/|youtube\.com/shorts/)([\w-]{11})#', $c['embed'], $m)) $embed = "https://www.youtube-nocookie.com/embed/$m[1]";
        elseif (preg_match('#vimeo\.com/(\d+)#', $c['embed'], $m)) $embed = "https://player.vimeo.com/video/$m[1]?dnt=1";
        elseif (preg_match('#open\.spotify\.com/(track|album|playlist|episode|show)/(\w+)#', $c['embed'], $m)) $embed = "https://open.spotify.com/embed/$m[1]/$m[2]";
    @endphp
    @if($embed)<iframe class="embed" loading="lazy" src="{{ $embed }}" title="{{ __('Eingebettetes Medium') }}" sandbox="allow-scripts allow-same-origin allow-popups allow-presentation" allowfullscreen></iframe>
    @else<a class="btn" href="{{ $c['embed'] }}" target="_blank" rel="noopener">{{ $c['embed'] }}</a>@endif
@endif
