<x-guest :title="__('E-Mail bestätigen')">
    <p class="mb-4 text-sm text-muted">{{ __('Wir haben dir einen Bestätigungslink geschickt.') }}</p>
    <form method="post" action="/email/resend">@csrf<button class="btn btn-primary w-full">{{ __('Erneut senden') }}</button></form>
    <form method="post" action="/logout" class="mt-2">@csrf<button class="btn w-full">{{ __('Abmelden') }}</button></form>
</x-guest>
