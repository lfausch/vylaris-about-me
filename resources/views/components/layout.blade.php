@props(['title'])
@php
    $menu = app(\App\Services\Navigation::class);
    ['area' => $area, 'sections' => $sections, 'more' => $more] = $menu->build(auth()->user(), $organization, request()->path());
    $workspaces = $area !== 'platform' && $organization ? $menu->workspaces(auth()->user(), $organization) : collect();
    $club = $organization?->isClub() ?? false;
    $logo = $area === 'company' ? $organization->companySettings()['logo'] : '';
    $tasks = auth()->user()->is_super_admin && $area !== 'platform' ? array_sum($menu->platformTasks()) : 0;
    $base = $organization?->isCompany() && $organization->slug ? \App\Services\Workspace::base($organization, request()) : null;
    $href = fn (string $path) => $base && preg_match('#^company($|/)#', $path) ? $base.substr($path, 7) : "/$path";
    if ($panel) {
        $workspaces = collect();
    }
    // The longest matching path wins, so "admin/settings" is not lit up on "admin/settings/legal".
    $current = collect($sections)->flatten(1)->merge($more)->pluck(0)->filter(fn ($p) => request()->is($p, "$p/*"))->sortByDesc(fn ($p) => strlen($p))->first();
@endphp
<x-html :title="$title">
<div class="lg:flex" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-60 -translate-x-full overflow-y-auto border-r border-line bg-panel p-3 transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" :class="menu && '!translate-x-0'">
        @if($area === 'app')
            <a href="/dashboard" class="mb-4 block px-2 pt-2"><x-logo /></a>
        @else
            <div class="mb-4 flex items-center gap-2 px-2 pt-2">
                @if($logo !== '')<img src="{{ route('media.show', $logo) }}" alt="" class="h-9 w-9 rounded-lg object-contain">@else<i class="bx {{ $area === 'platform' ? 'bx-shield-quarter' : 'bx-buildings' }} text-3xl text-primary"></i>@endif
                <div class="min-w-0">
                    <div class="truncate font-semibold">{{ $area === 'platform' ? ($brand['name'] ?? config('platform.branding.name')) : $organization->name }}</div>
                    <div class="text-xs uppercase tracking-wide text-primary">{{ $area === 'platform' ? __('Plattform-Verwaltung') : ($club ? __('Vereinsverwaltung') : __('Firmenverwaltung')) }}</div>
                </div>
            </div>
        @endif
        @if($workspaces->count() > 1)
            <div class="mb-3" x-data="{ open: false }">
                <button type="button" class="btn w-full !justify-between" @click="open = !open" :aria-expanded="open">
                    <span class="truncate"><i class="bx bx-transfer"></i> {{ $organization->is_personal ? __('Privat') : $organization->name }}</span><i class="bx bx-chevron-down"></i>
                </button>
                <div x-show="open" x-cloak x-transition class="mt-1 space-y-1">
                    @foreach($workspaces->where('id', '!=', $organization->id) as $item)
                        <form method="post" action="/organizations/{{ $item->id }}/switch">@csrf
                            <button class="nav-link w-full cursor-pointer text-left"><i class="bx {{ $item->is_personal ? 'bx-user' : 'bx-buildings' }}"></i> <span class="truncate">{{ $item->is_personal ? __('Privat') : $item->name }}</span></button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
        <nav aria-label="{{ $area === 'app' ? __('Hauptnavigation') : __('Verwaltung') }}" class="space-y-0.5">
            @foreach($sections as $heading => $items)
                @if($heading !== '' && $items)<div class="label !mb-1 px-2 pt-3">{{ __($heading) }}</div>@endif
                @foreach($items as $item)
                    @include('partials.nav-item')
                @endforeach
            @endforeach
            @if($more)
                <details class="pt-2" @if(in_array($current, array_column($more, 0), true)) open @endif>
                    <summary class="nav-link cursor-pointer list-none text-muted"><i class="bx bx-dots-horizontal-rounded text-lg"></i>{{ __('Erweitert') }}</summary>
                    <div class="mt-0.5 space-y-0.5 pl-2">
                        @foreach($more as $item)
                            @include('partials.nav-item')
                        @endforeach
                    </div>
                </details>
            @endif
        </nav>
        @if($area !== 'app' || auth()->user()->is_super_admin)
            <div class="mt-4 space-y-0.5 border-t border-line pt-3">
                @if($area === 'company')<a class="nav-link" href="/{{ $organization->slug }}" target="_blank" rel="noopener"><i class="bx bx-link-external text-lg"></i>{{ $club ? __('Vereinsseite') : __('Firmenseite') }}</a>@endif
                @if($area === 'platform')<a class="nav-link" href="/dashboard"><i class="bx bx-arrow-back text-lg"></i>{{ __('Zurück zur Plattform') }}</a>
                @elseif(auth()->user()->is_super_admin)<a class="nav-link" href="/admin"><i class="bx bx-shield-quarter text-lg"></i>{{ __('Plattform-Verwaltung') }}@if($tasks)<span class="ml-auto rounded-full bg-primary px-1.5 text-[11px] font-bold text-black">{{ $tasks }}</span>@endif</a>@endif
            </div>
        @endif
    </aside>
    <div class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-show="menu" x-cloak x-transition.opacity @click="menu = false"></div>
    <div class="min-w-0 flex-1">
        <header class="flex items-center gap-2 border-b border-line px-4 py-3">
            <button type="button" class="btn btn-sm lg:hidden" @click="menu = true" aria-label="{{ __('Menü') }}" aria-controls="sidebar" :aria-expanded="menu"><i class="bx bx-menu text-lg"></i></button>
            <button type="button" class="btn btn-sm ml-auto !text-muted" data-open-palette aria-label="{{ __('Suchen') }}" aria-keyshortcuts="Control+K Meta+K"><i class="bx bx-search text-lg"></i><span class="hidden sm:inline">{{ __('Suchen') }}</span><span class="kbd hidden md:inline" aria-hidden="true">Strg K</span></button>
            <div class="flex items-center gap-2" x-data="notices({{ \App\Models\Notice::where('user_id', auth()->id())->whereNull('read_at')->count() }})">
                <button type="button" class="btn btn-sm" data-mode-toggle aria-label="{{ __('Hell oder dunkel') }}"><i class="bx bx-adjust text-lg"></i></button>
                <a class="btn btn-sm relative" href="/notifications" aria-label="{{ __('Benachrichtigungen') }}"><i class="bx bx-bell text-lg"></i><span x-show="count" x-cloak x-text="count" class="absolute -right-1 -top-1 rounded-full bg-primary px-1.5 text-[10px] font-bold text-black"></span></a>
                <a class="btn btn-sm" href="/account"><i class="bx bx-user text-lg"></i><span class="hidden sm:inline">{{ auth()->user()->name }}</span></a>
                <form method="post" action="/logout">@csrf<button class="btn btn-sm" aria-label="{{ __('Abmelden') }}"><i class="bx bx-log-out text-lg"></i></button></form>
            </div>
        </header>
        <main id="main" tabindex="-1" class="page mx-auto max-w-7xl p-4 outline-none sm:p-6">
            <div class="mb-5 flex flex-wrap items-center gap-3"><h1>{{ $title }}</h1><div class="ml-auto flex flex-wrap gap-2">{{ $actions ?? '' }}</div></div>
            <x-alerts />
            <div>{{ $slot }}</div>
            @if(! empty($brand['footer']) || ! empty($brand['support_email']))
                <footer class="mt-10 text-xs text-muted">{{ $brand['footer'] }} @if($brand['support_email']) · <a href="mailto:{{ $brand['support_email'] }}">{{ __('Support') }}</a>@endif</footer>
            @endif
        </main>
    </div>
</div>
</x-html>
