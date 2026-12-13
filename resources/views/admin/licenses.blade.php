<x-layout :title="__('Lizenzen')">
    @include('admin.nav')
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card"><h2 class="mb-2">{{ __('Diese Installation') }}</h2>
            <p class="text-sm">{{ __('Modus') }}: <b>{{ config('platform.mode') }}</b><br>{{ __('Installations-ID') }}: <code class="select-all">{{ $installation }}</code><br>{{ __('Status') }}: <span class="badge {{ $status['state'] === 'active' ? 'badge-on' : '' }}">{{ __($status['state']) }}</span><br>{{ __('Tarif') }}: {{ $status['plan'] ?? '–' }} · {{ __('Gültig bis') }}: {{ $status['expires'] ?? '–' }}</p>
            <form method="post" action="/admin/licenses/activate" class="mt-3">@csrf<x-field name="key" type="textarea" :label="__('Lizenzschlüssel aktivieren oder verlängern')" required class="font-mono" /><button class="btn btn-primary">{{ __('Aktivieren') }}</button></form>
            @foreach(array_reverse($history) as $h)<div class="text-xs text-muted">{{ dt($h['at']) }} · {{ $h['license'] }} · {{ $h['expires'] ?? '∞' }}</div>@endforeach
        </div>
        @if($canIssue)
            <div class="card"><h2 class="mb-2">{{ __('Lizenz ausstellen (Lizenzserver)') }}</h2>
                <form method="post" action="/admin/licenses/issue">@csrf<x-field name="customer" :label="__('Kunde')" required /><x-field name="plan" type="select" :label="__('Tarif')" :options="$plans->pluck('name', 'slug')->all()" /><x-field name="expires_at" type="date" :label="__('Ablaufdatum (leer = unbefristet)')" /><x-field name="installation_id" :label="__('Installations-ID (optional)')" />
                    <x-field name="renew" type="select" :label="__('Verlängert bestehende Lizenz')" :options="['' => '–'] + $licenses->pluck('customer', 'id')->all()" /><button class="btn btn-primary">{{ __('Ausstellen') }}</button></form></div>
            <div class="card lg:col-span-2">@foreach($licenses as $l)<details class="border-b border-line py-2 text-sm"><summary>{{ $l->customer }} · {{ $l->plan }} · {{ $l->expires_at?->format('d.m.Y') ?? '∞' }} {{ $l->revoked_at ? '· '.__('widerrufen') : '' }}</summary><code class="block select-all break-all text-xs">{{ $l->key }}</code>@if(! $l->revoked_at)<x-delete :action="'/admin/licenses/'.$l->id" :label="__('Widerrufen')" icon="bx-x" />@endif</details>@endforeach</div>
        @endif
    </div>
</x-layout>
