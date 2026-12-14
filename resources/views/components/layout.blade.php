@props(['title'])
@php
    $can = fn (string $p) => in_array('*', $permissions ?? [], true) || in_array($p, $permissions ?? [], true);
    $isCompany = $organization?->isCompany() ?? false;
    $hasPage = \App\Models\Employee::where('user_id', auth()->id())->where('status', 'active')->exists();
    // Employees without rights only see their own page and account.
    $employeeOnly = $hasPage && empty($permissions);
    $nav = array_filter([
        ['dashboard', 'bx-grid-alt', 'Übersicht', ! $employeeOnly],
        ['my-page', 'bx-user-pin', 'Meine Seite', $hasPage],
        ['company', 'bx-buildings', $organization?->isClub() ? 'Verein' : 'Unternehmen', ! $employeeOnly && (! $isCompany || $can('members.manage'))],
        ['profiles', 'bx-id-card', 'Profile', $can('profiles.view')],
        ['themes', 'bx-palette', 'Themes', $can('profiles.edit')],
        ['content', 'bx-news', 'Inhalte', $can('content.manage')],
        ['library', 'bx-images', 'Medien', $can('media.manage')],
        ['analytics', 'bx-line-chart', 'Analytics', $can('analytics.view')],
        ['inbox', 'bx-envelope', 'Posteingang', $can('profiles.edit')],
        ['domains', 'bx-globe', 'Domains', $can('domains.manage')],
        ['integrations', 'bx-plug', 'Integrationen', $can('integrations.manage')],
        ['automations', 'bx-git-branch', 'Automationen', $can('integrations.manage')],
        ['organization', 'bx-group', 'Organisation', $can('members.manage')],
        ['billing', 'bx-credit-card', 'Abrechnung', $can('billing.manage')],
        ['reseller', 'bx-store', 'Reseller', ($organization?->is_reseller ?? false) && $can('billing.manage')],
        ['developers', 'bx-code-alt', 'Entwickler', ! $employeeOnly],
        ['admin', 'bx-shield-quarter', 'Plattform', auth()->user()->is_super_admin],
    ], fn ($i) => $i[3]);

    // Administration has its own interface with its own sidebar.
    $area = match (true) {
        request()->is('admin', 'admin/*') && auth()->user()->is_super_admin => 'platform',
        request()->is('company', 'company/*') && $isCompany && $can('members.manage') => 'company',
        default => 'app',
    };
    $club = $organization?->isClub() ?? false;
    $sections = match ($area) {
        'platform' => [
            '' => [['admin', 'bx-pulse', 'Monitoring']],
            'Kunden' => [['admin/users', 'bx-user', 'Benutzer'], ['admin/organizations', 'bx-buildings', 'Organisationen'], ['admin/moderation', 'bx-flag', 'Moderation']],
            'Verkauf' => [['admin/plans', 'bx-package', 'Tarife'], ['admin/billing', 'bx-credit-card', 'Zahlungen'], ['admin/licenses', 'bx-key', 'Lizenzen']],
            'System' => [['admin/settings', 'bx-cog', 'Einstellungen'], ['admin/updates', 'bx-refresh', 'Updates'], ['admin/backups', 'bx-data', 'Backups'], ['admin/logs', 'bx-list-ul', 'Protokolle'], ['admin/plugins', 'bx-extension', 'Plugins']],
        ],
        'company' => array_filter([
            '' => [['company', 'bx-home', 'Übersicht']],
            'Personen' => array_values(array_filter([['company/team', 'bx-group', $club ? 'Mitglieder' : 'Mitarbeitende'], ['company/access', 'bx-lock-open-alt', 'Rollen und Zugriffe']])),
            'Auftritt' => $can('settings.manage') ? [['company/basics', 'bx-info-circle', 'Angaben'], ['company/design', 'bx-palette', 'Design'], ['company/links', 'bx-link', 'Firmen-Links'], ['company/rules', 'bx-slider', 'Vorgaben']] : [],
            'Einrichtung' => $can('settings.manage') ? [['company/setup', 'bx-navigation', 'Assistent'], ['company/domain', 'bx-check-shield', 'Domain und Freischaltung']] : [],
            'Auswertung' => array_values(array_filter([$can('analytics.view') ? ['company/statistics', 'bx-line-chart', 'Statistik'] : null, $can('billing.manage') ? ['company/billing', 'bx-credit-card', 'Abrechnung'] : null])),
        ]),
        default => [],
    };
    $companies = $area === 'company' ? ($organizations ?? collect())->filter->isCompany() : collect();
    $logo = $area === 'company' ? $organization->companySettings()['logo'] : '';
@endphp
<x-html :title="$title">
<div class="lg:flex" x-data="{ menu: false }">
    <aside class="fixed inset-y-0 left-0 z-40 w-60 -translate-x-full overflow-y-auto border-r border-line bg-panel p-3 transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" :class="menu && '!translate-x-0'">
        @if($area === 'app')
        <a href="/dashboard" class="mb-4 block px-2 pt-2"><x-logo /></a>
        @if(! empty($organizations) && $organizations->count() > 1)
            <div class="mb-3" x-data="{ open: false }">
                <button type="button" class="btn w-full !justify-between" @click="open = !open" :aria-expanded="open">
                    <span class="truncate">{{ $organization?->name }}</span><i class="bx bx-chevron-down"></i>
                </button>
                <div x-show="open" x-cloak x-transition class="mt-1 space-y-1">
                    @foreach($organizations as $item)
                        <form method="post" action="/organizations/{{ $item->id }}/switch">@csrf
                            <button class="nav-link w-full cursor-pointer text-left">{{ $item->name }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
        <nav aria-label="{{ __('Hauptnavigation') }}" class="space-y-0.5">
            @foreach($nav as [$path, $icon, $label])
                <a href="/{{ $path }}" class="nav-link" @if(request()->is($path, "$path/*")) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ __($label) }}</a>
            @endforeach
        </nav>
        @else
            <div class="mb-4 flex items-center gap-2 px-2 pt-2">
                @if($logo !== '')<img src="{{ route('media.show', $logo) }}" alt="" class="h-9 w-9 rounded-lg object-contain">@else<i class="bx {{ $area === 'platform' ? 'bx-shield-quarter' : 'bx-buildings' }} text-3xl text-primary"></i>@endif
                <div class="min-w-0">
                    <div class="truncate font-semibold">{{ $area === 'platform' ? ($brand['name'] ?? config('platform.branding.name')) : $organization->name }}</div>
                    <div class="text-xs uppercase tracking-wide text-primary">{{ $area === 'platform' ? __('Plattform-Verwaltung') : ($club ? __('Vereinsverwaltung') : __('Firmenverwaltung')) }}</div>
                </div>
            </div>
            @if($companies->count() > 1)
                <div class="mb-3 space-y-1 border-b border-line pb-3">
                    @foreach($companies->where('id', '!=', $organization->id) as $item)
                        <form method="post" action="/organizations/{{ $item->id }}/switch">@csrf<input type="hidden" name="to" value="company">
                            <button class="nav-link w-full cursor-pointer text-left text-xs"><i class="bx bx-transfer"></i> <span class="truncate">{{ $item->name }}</span></button>
                        </form>
                    @endforeach
                </div>
            @endif
            <nav aria-label="{{ __('Verwaltung') }}" class="space-y-0.5">
                @foreach($sections as $heading => $items)
                    @if($heading !== '' && $items)<div class="label !mb-1 px-2 pt-3">{{ __($heading) }}</div>@endif
                    @foreach($items as [$path, $icon, $label])
                        <a href="/{{ $path }}" class="nav-link" @if(request()->is($path) || (! in_array($path, ['admin', 'company'], true) && request()->is("$path/*"))) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ __($label) }}</a>
                    @endforeach
                @endforeach
            </nav>
            <div class="mt-4 space-y-0.5 border-t border-line pt-3">
                @if($area === 'company')<a class="nav-link" href="/{{ $organization->slug }}" target="_blank" rel="noopener"><i class="bx bx-link-external text-lg"></i>{{ $club ? __('Vereinsseite') : __('Firmenseite') }}</a>@endif
                <a class="nav-link" href="/dashboard"><i class="bx bx-arrow-back text-lg"></i>{{ __('Zurück zur Plattform') }}</a>
            </div>
        @endif
    </aside>
    <div class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-show="menu" x-cloak x-transition.opacity @click="menu = false"></div>
    <div class="min-w-0 flex-1">
        <header class="flex items-center gap-2 border-b border-line px-4 py-3">
            <button type="button" class="btn btn-sm lg:hidden" @click="menu = true" aria-label="{{ __('Menü') }}"><i class="bx bx-menu text-lg"></i></button>
            <div class="ml-auto flex items-center gap-2" x-data="notices({{ \App\Models\Notice::where('user_id', auth()->id())->whereNull('read_at')->count() }})">
                <button type="button" class="btn btn-sm" data-mode-toggle aria-label="{{ __('Hell oder dunkel') }}"><i class="bx bx-adjust text-lg"></i></button>
                <a class="btn btn-sm relative" href="/notifications" aria-label="{{ __('Benachrichtigungen') }}"><i class="bx bx-bell text-lg"></i><span x-show="count" x-cloak x-text="count" class="absolute -right-1 -top-1 rounded-full bg-primary px-1.5 text-[10px] font-bold text-black"></span></a>
                <a class="btn btn-sm" href="/account"><i class="bx bx-user text-lg"></i><span class="hidden sm:inline">{{ auth()->user()->name }}</span></a>
                <form method="post" action="/logout">@csrf<button class="btn btn-sm" aria-label="{{ __('Abmelden') }}"><i class="bx bx-log-out text-lg"></i></button></form>
            </div>
        </header>
        <main class="page mx-auto max-w-7xl p-4 sm:p-6">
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
