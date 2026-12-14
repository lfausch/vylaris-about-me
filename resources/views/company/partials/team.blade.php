<div class="card mb-3">
    <h2 class="mb-1">{{ __('Erste Personen') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Jede Person erhält eine fertige Seite und eine Einladung. Ganze Listen importierst du unter Mitarbeitende.') }}</p>
    @if($people)<p class="mb-3"><span class="badge badge-on">{{ trans_choice(':count Person erfasst.|:count Personen erfasst.', $people, ['count' => $people]) }}</span></p>@endif
    @unless($own)
        <form method="post" action="/company/team/self" class="mb-4">@csrf<button class="btn"><i class="bx bx-id-card"></i> {{ __('Auch für mich eine Seite anlegen') }}</button></form>
    @endunless
    <form method="post" action="/company/team">@csrf<input type="hidden" name="wizard" value="1">
        @include('company.partials.person', ['employee' => null])
        <button class="btn btn-primary"><i class="bx bx-user-plus"></i> {{ __('Hinzufügen und einladen') }}</button>
    </form>
</div>
<form method="post" action="/company/setup/finish">@csrf<div class="flex flex-wrap gap-2"><button class="btn btn-primary">{{ __('Einrichtung abschliessen') }}</button><a class="btn" href="/company/team">{{ __('Liste importieren') }}</a></div></form>
