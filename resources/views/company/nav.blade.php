<nav class="mb-4 flex flex-wrap gap-1" aria-label="{{ $company->isClub() ? __('Verein') : __('Unternehmen') }}">
    @foreach(['company' => ['Übersicht', 'bx-home'], 'company/team' => [$company->isClub() ? 'Mitglieder' : 'Mitarbeitende', 'bx-group'], 'company/links' => ['Firmen-Links', 'bx-link'],
        'company/basics' => ['Angaben', 'bx-info-circle'], 'company/design' => ['Design', 'bx-palette'], 'company/rules' => ['Vorgaben', 'bx-slider'], 'company/domain' => ['Domain und Freischaltung', 'bx-check-shield']] as $path => [$label, $icon])
        <a class="btn btn-sm {{ request()->is($path) || ($path === 'company/team' && request()->is('company/team/*')) ? 'btn-primary' : '' }}" href="/{{ $path }}"><i class="bx {{ $icon }}"></i> {{ __($label) }}</a>
    @endforeach
</nav>
