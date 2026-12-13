<x-guest :title="__('Einladung')">
    <p class="mb-4">{{ __('Du wurdest zu :org als :role eingeladen.', ['org' => $invitation->organization->name, 'role' => __($invitation->role->name)]) }}</p>
    @auth
        <form method="post" action="/invite/{{ $token }}">@csrf<button class="btn btn-primary w-full">{{ __('Einladung annehmen') }}</button></form>
    @else
        <p class="mb-3 text-sm text-muted">{{ __('Melde dich mit :email an oder erstelle ein Konto.', ['email' => $invitation->email]) }}</p>
        <a class="btn btn-primary w-full" href="/login">{{ __('Anmelden') }}</a><a class="btn mt-2 w-full" href="/register">{{ __('Konto erstellen') }}</a>
    @endauth
</x-guest>
