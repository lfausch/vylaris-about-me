<b class="swatch swatch-{{ $tokens['pattern'] }}" style="background-color:{{ $tokens['bg'] }};--a:{{ $tokens['bg'] }};--b:{{ $tokens['bg2'] }};--ink:{{ $tokens['text'] }}" aria-hidden="true">
    <i style="background:{{ $tokens['primary'] }}"></i>
    @foreach([1, 2, 3] as $line)<u style="background:{{ $tokens['button'] === 'solid' ? $tokens['primary'] : 'transparent' }};border:1px solid {{ $tokens['primary'] }};border-radius:{{ min((int) $tokens['radius'], 12) }}px"></u>@endforeach
</b>
