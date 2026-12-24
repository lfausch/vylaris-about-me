<x-layout :title="__('Updates')">
    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Status --}}
        <div class="card lg:col-span-3">
            <div class="flex flex-wrap items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-2xl {{ $available ? 'bg-primary/15 text-primary' : ($error ? 'bg-red-500/15 text-red-400' : 'bg-emerald-500/15 text-emerald-400') }}">
                    <i class="bx {{ $available ? 'bx-cloud-download' : ($error ? 'bx-error' : 'bx-check-circle') }}"></i>
                </span>
                <div class="min-w-[14rem] flex-1">
                    @if($available)
                        <h2 class="text-lg font-semibold">{{ __('Version :version ist verfügbar', ['version' => $available['version']]) }}</h2>
                    @elseif($error)
                        <h2 class="text-lg font-semibold">{{ __('GitHub war nicht erreichbar:') }}</h2>
                        <p class="text-sm text-red-400">{{ $error }}</p>
                    @else
                        <h2 class="text-lg font-semibold">{{ __('Du bist auf dem neuesten Stand') }}</h2>
                    @endif
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                        <span>{{ __('Installierte Version') }}: <b class="text-ink">{{ config('platform.version') }}</b></span>
                        <span class="badge {{ $channel === 'beta' ? 'badge-on' : '' }}">{{ $channel === 'beta' ? 'Beta' : 'Stable' }}</span>
                        @if($checked)<span>{{ __('Zuletzt geprüft') }}: {{ dt(\Carbon\Carbon::parse($checked)) }}</span>@endif
                    </p>
                    @error('package')<p class="mt-2 text-sm text-red-400" role="alert"><i class="bx bx-error"></i> {{ $message }}</p>@enderror
                    @unless($configured)<p class="mt-2 text-sm text-muted"><i class="bx bx-info-circle"></i> {{ __('Diese Installation hat noch keinen Update-Schlüssel. Er ist in jedem signierten Release enthalten: die ZIP einmal von GitHub laden und darüber entpacken.') }}</p>@endunless
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="post" action="/admin/updates">@csrf<input type="hidden" name="action" value="check"><button class="btn"><i class="bx bx-refresh"></i> {{ __('Jetzt suchen') }}</button></form>
                    @if($available && $configured)
                        <form method="post" action="/admin/updates" data-confirm="{{ __('Vor dem Update wird automatisch ein Backup erstellt. Fortfahren?') }}" data-confirm-title="{{ __('Update installieren?') }}" data-confirm-label="{{ __('Installieren') }}">@csrf<input type="hidden" name="action" value="install"><button class="btn btn-primary"><i class="bx bx-download"></i> {{ __('Jetzt installieren') }}</button></form>
                    @endif
                </div>
            </div>
            @if($available)
                <div class="mt-4 border-t border-line pt-4">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold">{{ __('Release-Notizen') }}</h3>
                        @if($available['url'])<a class="text-sm text-primary" href="{{ $available['url'] }}" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Auf GitHub ansehen') }}</a>@endif
                    </div>
                    @if($notes !== '')<div class="prose-lite max-h-72 overflow-auto text-sm">{!! $notes !!}</div>@endif
                </div>
            @endif
        </div>

        {{-- Neuigkeiten --}}
        <div class="card lg:col-span-2">
            <h2 class="mb-4 flex items-center gap-2 text-base font-semibold"><i class="bx bx-news text-primary"></i> {{ __('Neuigkeiten') }}</h2>
            <ol class="relative space-y-3 border-l border-line pl-5">
                @forelse($changelog as $entry)
                    @php $current = $entry['version'] === $installed; @endphp
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1.5 size-2.5 rounded-full border-2 {{ $current ? 'border-primary bg-primary' : 'border-line bg-panel' }}"></span>
                        <details @if($loop->first || $current) open @endif class="group rounded-xl border border-line px-4 py-3">
                            <summary class="flex cursor-pointer list-none items-center gap-2">
                                <b>{{ $entry['version'] }}</b>
                                @if($current)<span class="badge badge-on">{{ __('Installiert') }}</span>@endif
                                <span class="text-xs text-muted">{{ count($entry['items']) === 1 ? __('1 Änderung') : __(':count Änderungen', ['count' => count($entry['items'])]) }}</span>
                                <i class="bx bx-chevron-down ml-auto text-muted transition group-open:rotate-180"></i>
                            </summary>
                            <ul class="mt-3 space-y-2 text-sm">
                                @foreach($entry['items'] as $item)
                                    <li class="flex gap-2"><i class="bx bx-check mt-0.5 shrink-0 text-primary"></i><span class="min-w-0 [&_a]:text-primary [&_code]:rounded [&_code]:bg-line/60 [&_code]:px-1 [&_code]:text-xs">{!! $item !!}</span></li>
                                @endforeach
                            </ul>
                        </details>
                    </li>
                @empty
                    <li class="text-sm text-muted">{{ __('Noch keine Einträge.') }}</li>
                @endforelse
            </ol>
        </div>

        {{-- Einstellungen, Paket, Verlauf --}}
        <div class="space-y-4">
            <form method="post" action="/admin/updates" class="card">@csrf<input type="hidden" name="action" value="settings">
                <h2 class="mb-3 flex items-center gap-2 text-base font-semibold"><i class="bx bx-cog text-primary"></i> {{ __('Einstellungen') }}</h2>
                <x-field name="channel" type="select" :label="__('Update-Kanal')" :value="$channel" :options="['stable' => __('Stable (Releases)'), 'beta' => __('Beta (Releases und Vorabversionen)')]" />
                <p class="mb-3 text-xs text-muted">{{ __('Stable installiert nur fertige Releases, Beta zusätzlich auch Vorabversionen.') }}</p>
                <label class="mb-1 flex items-center gap-2 text-sm"><input type="checkbox" name="auto" value="1" @checked($automatic)> {{ __('Neue Versionen automatisch installieren') }}</label>
                <p class="mb-3 text-xs text-muted">{{ __('Geprüft wird einmal täglich ab 03:00 Uhr über den Cron. Vor jedem Update wird ein Backup erstellt.') }}</p>
                <button class="btn btn-primary">{{ __('Speichern') }}</button>
                <p class="mt-3 text-xs text-muted">{{ __('Quelle') }}: github.com/{{ $repository }}</p>
            </form>

            @if($configured)
                <details class="card group" @if($errors->has('package')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-2 text-base font-semibold"><i class="bx bx-upload text-primary"></i> {{ __('Paket manuell installieren') }}<i class="bx bx-chevron-down ml-auto text-muted transition group-open:rotate-180"></i></summary>
                    <form method="post" action="/admin/updates" enctype="multipart/form-data" class="mt-3" data-confirm="{{ __('Vor dem Update wird automatisch ein Backup erstellt. Fortfahren?') }}" data-confirm-title="{{ __('Update installieren?') }}" data-confirm-label="{{ __('Installieren') }}">@csrf<input type="hidden" name="action" value="upload">
                        <x-field name="package" type="file" :label="__('Signiertes Release-Paket (ZIP)')" accept=".zip" />
                        <button class="btn">{{ __('Hochladen und installieren') }}</button>
                    </form>
                </details>
            @endif

            <div class="card">
                <h2 class="mb-3 flex items-center gap-2 text-base font-semibold"><i class="bx bx-history text-primary"></i> {{ __('Update-Historie') }}</h2>
                @forelse($history as $h)
                    <div class="flex items-center justify-between gap-2 border-t border-line py-2 text-sm first:border-t-0 first:pt-0">
                        <div class="min-w-0"><b>{{ $h->from_version }} → {{ $h->to_version }}</b><div class="text-xs text-muted"><x-time :at="$h->created_at" /></div></div>
                        <span class="badge shrink-0">{{ __($h->status) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-muted">{{ __('Noch keine Updates.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
