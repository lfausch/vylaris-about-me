@if($c['title'])<h2 class="center">{{ $c['title'] }}</h2>@endif
@if($c['mode'] === 'countdown' && $c['target'])
    <p class="center" style="font-size:1.8rem;font-weight:700" data-countdown="{{ \Carbon\Carbon::parse($c['target'], 'Europe/Zurich')->toIso8601String() }}">{{ \Carbon\Carbon::parse($c['target'])->format('d.m.Y H:i') }}</p>
@elseif($c['mode'] === 'calendar')
    @foreach(collect($c['events'])->filter(fn ($e) => $e['at'] >= now()->subDay()->format('Y-m-d\TH:i'))->sortBy('at') as $event)
        <div class="row"><span><b>{{ $event['title'] }}</b><br><small class="muted">{{ $event['place'] }}</small></span><span>{{ $event['at'] ? \Carbon\Carbon::parse($event['at'])->format('d.m.Y H:i') : '' }}</span></div>
    @endforeach
@elseif($c['mode'] === 'poll')
    @php $total = array_sum($extra); @endphp
    <form method="post" action="/{{ $profile->path() }}/vote/{{ $uid }}">@csrf
        @foreach($c['options'] as $i => $option)
            <button class="btn" name="option" value="{{ $i }}" @disabled($preview)>{{ $option['label'] }}</button>
            @if($total)<small class="muted">{{ round(($extra[$i] ?? 0) / $total * 100) }} %</small><div class="bar" style="width: {{ ($extra[$i] ?? 0) / $total * 100 }}%"></div>@endif
        @endforeach
    </form>
@elseif($c['mode'] === 'faq')
    @foreach($c['faq'] as $item)<details class="row" style="display:block"><summary><b>{{ $item['q'] }}</b></summary><p style="white-space:pre-line">{{ $item['a'] }}</p></details>@endforeach
@endif
