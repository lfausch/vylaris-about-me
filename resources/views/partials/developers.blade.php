<div x-data="{ tab: 'api' }">
    <div class="mb-3 flex flex-wrap gap-2">@foreach(['api' => 'API', 'plugins' => 'Plugins', 'changelog' => 'Änderungsprotokoll'] as $k => $l)<button type="button" class="btn btn-sm" :class="tab === '{{ $k }}' && 'btn-primary'" @click="tab = '{{ $k }}'">{{ __($l) }}</button>@endforeach
        @auth<a class="btn btn-sm ml-auto" href="/integrations"><i class="bx bx-key"></i> {{ __('Schlüssel und Webhooks') }}</a>@endauth</div>
    <p class="mb-2 text-xs text-muted">{{ __('Version') }} {{ config('platform.version') }} · API v1</p>
    <div class="card prose-lite overflow-x-auto text-sm" x-show="tab === 'api'">{!! $api !!}</div>
    <div class="card prose-lite overflow-x-auto text-sm" x-show="tab === 'plugins'" x-cloak>{!! $plugins !!}</div>
    <div class="card prose-lite text-sm" x-show="tab === 'changelog'" x-cloak>{!! $changelog !!}</div>
</div>
@auth
    <div class="card mt-4"><h2 class="mb-3">{{ __('Entwicklerkonto') }}</h2>
        @if(! auth()->user()->is_developer)
            <form method="post" action="/developers/join">@csrf<x-field name="terms" type="checkbox" :label="__('Ich akzeptiere die Regeln für Plugins.')" required /><button class="btn btn-primary">{{ __('Entwickler werden') }}</button></form>
        @else
            @foreach($own as $p)<div class="text-sm">{{ $p->name }} {{ $p->version }} <span class="badge">{{ __($p->status) }}</span></div>@endforeach
            <form method="post" action="/developers/plugins" class="mt-3">@csrf<x-field name="manifest" type="textarea" :label="__('Manifest (JSON)')" rows="10" class="font-mono" required /><button class="btn btn-primary">{{ __('Zur Prüfung einreichen') }}</button></form>
        @endif
    </div>
@endauth
