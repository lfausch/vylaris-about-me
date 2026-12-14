@if($company->suspended_at)
    <div class="card mb-4 !border-red-400/50"><i class="bx bx-block text-red-400"></i> {{ __('Diese Organisation ist gesperrt.') }}</div>
@elseif(! $company->approved_at)
    <div class="card mb-4 !border-amber-400/50">
        <h2 class="mb-1"><i class="bx bx-time-five"></i> {{ __('Noch nicht öffentlich') }}</h2>
        @if($company->rejected_at)
            <p class="text-sm">{{ __('Die Plattform-Verwaltung hat die Freischaltung abgelehnt. Du kannst nach einer Korrektur erneut anfragen.') }}</p>
        @elseif($company->review_requested_at)
            <p class="text-sm">{{ __('Deine Anfrage liegt bei der Plattform-Verwaltung. Du kannst inzwischen alles einrichten.') }}</p>
        @else
            <p class="text-sm">{{ __('Du kannst alles einrichten und in der Vorschau ansehen. Besucher sehen die Seiten erst nach der Freischaltung: sofort mit bestätigter Domain oder durch die Plattform-Verwaltung.') }}</p>
        @endif
        <div class="mt-3 flex flex-wrap gap-2">
            <a class="btn btn-sm btn-primary" href="/company/domain">{{ __('Domain bestätigen') }}</a>
            @if(! $company->review_requested_at)<form method="post" action="/company/review">@csrf<button class="btn btn-sm">{{ __('Ohne Domain: Prüfung anfragen') }}</button></form>@endif
        </div>
    </div>
@endif
