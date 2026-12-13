<div class="center">
    @if($c['cover'] && isset($extra[$c['cover']]))<img class="cover" src="{{ route('media.show', $c['cover']) }}" alt="{{ $extra[$c['cover']]->alt }}">@endif
    @if($c['avatar'] && isset($extra[$c['avatar']]))<img class="avatar" src="{{ route('media.show', $c['avatar']) }}" alt="{{ $extra[$c['avatar']]->alt ?: $c['name'] }}">@endif
    <h1>{{ $c['display_name'] ?: $c['name'] }} @if($c['show_verified'] && $profile->verified_at)<i class="bx bxs-badge-check" style="color:var(--t-primary)" title="{{ __('Verifiziert') }}" aria-label="{{ __('Verifiziert') }}"></i>@endif</h1>
    @if($c['display_name'] && $c['name'])<p class="muted">{{ $c['name'] }}</p>@endif
    @if($c['location'])<p class="muted"><i class="bx bx-map"></i> {{ $c['location'] }}</p>@endif
    @if($c['description'])<p style="white-space:pre-line">{{ $c['description'] }}</p>@endif
    @foreach($c['facts'] as $fact)<div class="row"><span class="muted">{{ $fact['label'] }}</span><span>{{ $fact['value'] }}</span></div>@endforeach
</div>
