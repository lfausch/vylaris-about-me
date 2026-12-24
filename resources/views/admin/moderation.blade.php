<x-layout :title="__('Moderation')">
    <h2 class="mb-2">{{ __('Prüfwarteschlange') }}</h2>
    @forelse($reports as $r)
        <div class="card mb-3"><div class="flex flex-wrap items-center gap-2"><b>{{ $r->profile->title }}</b><a class="text-sm text-primary" href="/{{ $r->profile->path() }}" target="_blank" rel="noopener">/{{ $r->profile->path() }}</a><span class="badge">{{ __($r->reason) }}</span><span class="badge {{ in_array($r->status, ['open', 'escalated']) ? 'badge-on' : '' }}">{{ __($r->status) }} · {{ __('Stufe') }} {{ $r->level }}</span><span class="text-xs text-muted">{{ dt($r->created_at) }}</span>
            <form method="post" action="/admin/profiles/{{ $r->profile_id }}/verify" class="ml-auto">@csrf<button class="btn btn-sm">{{ $r->profile->verified_at ? __('Verifizierung entfernen') : __('Seite verifizieren') }}</button></form></div>
            <p class="my-2 text-sm">{{ $r->details }} <span class="text-muted">{{ $r->reporter_email }}</span></p>
            <form method="post" action="/admin/moderation/reports/{{ $r->id }}" class="flex flex-wrap gap-2">@csrf<select class="input !w-52 !py-1" name="action" aria-label="{{ __('Aktion') }}">@foreach(['note' => 'Nur Notiz', 'dismiss' => 'Abweisen', 'escalate' => 'Eskalieren', 'restrict' => 'Temporär einschränken', 'suspend_profile' => 'Seite sperren', 'suspend_user' => 'Benutzer sperren'] as $a => $l)<option value="{{ $a }}">{{ __($l) }}</option>@endforeach</select>
                <input class="input !w-24 !py-1" type="number" name="days" placeholder="{{ __('Tage') }}" aria-label="{{ __('Tage') }}"><input class="input !w-64 !py-1" name="note" placeholder="{{ __('Interne Notiz') }}" aria-label="{{ __('Interne Notiz') }}"><button class="btn btn-sm">{{ __('Ausführen') }}</button></form>
        </div>
    @empty<x-empty class="card mb-3" icon="bx-flag" :title="__('Keine Meldungen')">{{ __('Gemeldete Seiten erscheinen hier zur Prüfung.') }}</x-empty>@endforelse
    {{ $reports->links() }}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card"><h2 class="mb-2">{{ __('Moderationshistorie') }}</h2>@foreach($actions as $a)<div class="flex items-center gap-2 border-b border-line py-1 text-xs"><span class="flex-1">{{ dt($a->created_at) }} · {{ __($a->action) }} · {{ $a->profile?->title }} · {{ $a->moderator?->name }} {{ $a->note }}</span>
            @if($a->reverted_at)<span class="badge">{{ __('aufgehoben') }}</span>@elseif(in_array($a->action, ['restrict', 'suspend_profile', 'suspend_user']))<form method="post" action="/admin/moderation/actions/{{ $a->id }}/revert">@csrf<button class="btn btn-sm">{{ __('Aufheben') }}</button></form>@endif</div>@endforeach</div>
        <div class="card"><h2 class="mb-2">{{ __('Automatische Regeln') }}</h2><p class="mb-2 text-xs text-muted">{{ __('Geprüft beim Veröffentlichen. «Markieren» erzeugt eine Meldung, «Blockieren» verhindert die Veröffentlichung.') }}</p>
            @foreach($rules as $rule)<div class="flex items-center gap-2 text-sm"><span class="flex-1">{{ $rule->term }} ({{ $rule->action === 'block' ? __('Blockieren') : __('Markieren') }})</span><x-delete :action="'/admin/moderation/rules/'.$rule->id" /></div>@endforeach
            <form method="post" action="/admin/moderation/rules" class="mt-3 grid grid-cols-[1fr_10rem_auto] items-end gap-2">@csrf<x-field name="term" :label="__('Begriff oder Domain')" required /><x-field name="action" type="select" :label="__('Aktion')" :options="['flag' => __('Markieren'), 'block' => __('Blockieren')]" /><button class="btn mb-3">{{ __('Hinzufügen') }}</button></form></div>
    </div>
</x-layout>
