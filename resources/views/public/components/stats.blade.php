<div class="stats">
    @foreach($c['items'] as $i => $item)<div><b>{{ $extra[$i] ?? '' }}</b><span class="muted">{{ $item['label'] }}</span></div>@endforeach
</div>
