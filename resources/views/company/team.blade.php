<x-layout :title="$company->isClub() ? __('Mitglieder') : __('Mitarbeitende')">
    @include('company.status', ['compact' => true])
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="badge {{ $seats[1] !== null && $seats[0] >= $seats[1] ? '!border-amber-400 !text-amber-400' : '' }}">{{ __('Plätze belegt') }}: {{ $seats[0] }} / {{ $seats[1] ?? '∞' }}</span>
        @if($seats[1] !== null && $seats[0] >= $seats[1])<a class="btn btn-sm" href="/company/billing"><i class="bx bx-up-arrow-circle"></i> {{ __('Tarif erweitern') }}</a>@endif
        <a class="btn btn-sm ml-auto" href="/company/team/export"><i class="bx bx-download"></i> {{ __('Als CSV exportieren') }}</a>
        @unless($own)<form method="post" action="/company/team/self">@csrf<button class="btn btn-sm"><i class="bx bx-id-card"></i> {{ __('Auch für mich eine Seite anlegen') }}</button></form>@endunless
    </div>
    <div x-data="{ way: @js($errors->has('list') || $errors->has('file') ? 'list' : (session('tab') ?: 'one')), add: @js($employees->total() === 0 || $errors->any()) }">
    <button type="button" class="btn btn-primary mb-4" @click="add = !add" :aria-expanded="add"><i class="bx" :class="add ? 'bx-x' : 'bx-user-plus'"></i> {{ $company->isClub() ? __('Mitglied hinzufügen') : __('Person hinzufügen') }}</button>
    <div class="mb-4 max-w-3xl" x-show="add" x-cloak>
        <div class="mb-3 flex flex-wrap gap-1" role="tablist">
            @foreach(['one' => ['Einzeln', 'bx-user-plus'], 'list' => ['Liste importieren', 'bx-list-plus'], 'link' => ['Beitrittslink', 'bx-link-alt']] as $key => [$label, $icon])
                <button type="button" role="tab" class="btn btn-sm" :class="way === '{{ $key }}' && 'btn-primary'" :aria-selected="way === '{{ $key }}'" @click="way = '{{ $key }}'"><i class="bx {{ $icon }}"></i> {{ __($label) }}</button>
            @endforeach
        </div>
        <form method="post" action="/company/team" class="card" x-show="way === 'one'">@csrf
            @include('company.partials.person', ['employee' => null])
            <button class="btn btn-primary">{{ __('Hinzufügen und einladen') }}</button>
        </form>
            <form method="post" action="/company/team/import" enctype="multipart/form-data" class="card" x-show="way === 'list'" x-cloak>@csrf
                <p class="mb-2 text-xs text-muted">{{ __('Eine Person pro Zeile: Name; E-Mail; Funktion; Telefon; Abteilung. Aus Excel als CSV speichern oder direkt einfügen.') }}</p>
                <x-field name="list" type="textarea" :label="__('Liste')" placeholder="Anna Muster; anna@firma.ch; Verkauf" />
                <x-field name="file" type="file" :label="__('Oder CSV-Datei')" accept=".csv,text/csv,text/plain" />
                @include('company.partials.linkchoice', ['chosen' => []])
                <x-field name="send" type="checkbox" :label="__('Einladung per E-Mail senden')" :value="true" />
                <x-field name="publish" type="checkbox" :label="__('Seite sofort veröffentlichen (sonst beim Annehmen der Einladung)')" />
                <button class="btn">{{ __('Importieren') }}</button>
            </form>
            <div class="card" x-show="way === 'link'" x-cloak>
                <p class="mb-2 text-xs text-muted">{{ __('Ein Link für alle. Wer eine bestätigte Adresse eurer Domain hat, ist sofort dabei, alle anderen gibst du hier frei.') }}</p>
                @if($company->join_code)
                    <code class="mb-2 block break-all select-all">{{ route('join', $company->join_code) }}</code>
                    <div class="flex flex-wrap gap-2">
                        <x-copy :text="route('join', $company->join_code)" :label="__('Link kopieren')" />
                        <form method="post" action="/company/team/join-link">@csrf<button class="btn btn-sm">{{ __('Neuen Link erzeugen') }}</button></form>
                        <form method="post" action="/company/team/join-link">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">{{ __('Deaktivieren') }}</button></form>
                    </div>
                @else
                    <form method="post" action="/company/team/join-link">@csrf<button class="btn btn-sm">{{ __('Link erstellen') }}</button></form>
                @endif
            </div>
    </div>
    </div>
    <div class="card">
        @if($employees->total() > 8 || request('q'))<form method="get" class="mb-3 flex gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}"><button class="btn">{{ __('Suchen') }}</button></form>@endif
        <div class="overflow-x-auto"><table class="table">
            @forelse($employees as $e)
                <tr>
                    <td><a class="text-primary" href="/company/team/{{ $e->id }}">{{ $e->name }}</a><div class="text-xs text-muted">{{ $e->email }}@if($e->user && ! $e->user->email_verified_at) · {{ __('Adresse nicht bestätigt') }}@endif</div></td>
                    <td class="text-xs">{{ $e->job_title }}@if($e->department)<div class="text-muted">{{ $e->department }}</div>@endif</td>
                    <td><span class="badge {{ $e->status === 'active' ? 'badge-on' : '' }}">{{ ['active' => __('Aktiv'), 'invited' => __('Eingeladen'), 'requested' => __('Anfrage')][$e->status] }}</span></td>
                    <td><div class="flex flex-wrap justify-end gap-2">
                        @if($e->profile?->published_version_id)<a class="btn btn-sm" href="/{{ $company->slug }}/{{ $e->profile->slug }}" target="_blank" rel="noopener" aria-label="{{ __('Öffnen') }}"><i class="bx bx-link-external"></i></a>@endif
                        @if($e->status === 'invited')
                            <form method="post" action="/company/team/{{ $e->id }}/invite">@csrf<input type="hidden" name="send" value="1"><button class="btn btn-sm"><i class="bx bx-mail-send"></i> {{ __('Erneut senden') }}</button></form>
                            <form method="post" action="/company/team/{{ $e->id }}/invite">@csrf<button class="btn btn-sm"><i class="bx bx-link"></i> {{ __('Link') }}</button></form>
                        @elseif($e->status === 'requested')
                            <form method="post" action="/company/team/{{ $e->id }}/approve">@csrf<button class="btn btn-sm btn-primary">{{ __('Freischalten') }}</button></form>
                        @endif
                        <x-delete :action="'/company/team/'.$e->id" :label="$e->status === 'requested' ? __('Ablehnen') : __('Entfernen')" icon="bx-user-x" />
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="bx-group" :title="__('Noch niemand erfasst')">{{ __('Füge Mitarbeitende hinzu, damit sie ihre eigene Seite erhalten.') }}</x-empty></td></tr>
            @endforelse
        </table></div>
        {{ $employees->links() }}
    </div>
</x-layout>
