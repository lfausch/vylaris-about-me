@if($c['company'])<h2>{{ $c['company'] }}</h2>@endif
@if($c['about'])<p style="white-space:pre-line">{{ $c['about'] }}</p>@endif
@if($c['hours'])<h2><i class="bx bx-time"></i> {{ __('Öffnungszeiten') }}</h2>@foreach($c['hours'] as $h)<div class="row"><span>{{ $h['day'] }}</span><span>{{ $h['time'] }}</span></div>@endforeach @endif
@if($c['locations'])<h2><i class="bx bx-map"></i> {{ __('Standorte') }}</h2>@foreach($c['locations'] as $l)<p><b>{{ $l['name'] }}</b><br>{{ $l['address'] }} @if($l['map'])<a href="{{ $l['map'] }}" target="_blank" rel="noopener">{{ __('Karte') }}</a>@endif</p>@endforeach @endif
@if($c['services'])<h2>{{ __('Dienstleistungen') }}</h2>@foreach($c['services'] as $s)<div class="row"><span><b>{{ $s['name'] }}</b><br><small class="muted">{{ $s['text'] }}</small></span><span>{{ $s['price'] }}</span></div>@endforeach @endif
@if($c['people'])<h2>{{ __('Ansprechpartner') }}</h2>@foreach($c['people'] as $p)<p><b>{{ $p['name'] }}</b> · <span class="muted">{{ $p['role'] }}</span><br>@if($p['email'])<a href="mailto:{{ $p['email'] }}">{{ $p['email'] }}</a>@endif {{ $p['phone'] }}</p>@endforeach @endif
