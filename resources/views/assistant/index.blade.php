<x-layout :title="__('KI-Assistent')">
    <div class="max-w-3xl space-y-4">
        @if($run?->pending())
            <div class="card flex items-center gap-3" x-data x-init="setInterval(async () => { const r = await fetch('/assistant/{{ $run->id }}', { headers: { Accept: 'application/json' } }); if (r.ok && !(await r.json()).pending) location.reload() }, 3000)">
                <i class="bx bx-loader-alt bx-spin text-2xl text-primary"></i>
                <div><b>{{ __('Ich suche nach öffentlichen Angaben zu dir.') }}</b><div class="text-sm text-muted">{{ __('Das dauert meist ein bis zwei Minuten. Du kannst die Seite verlassen und später zurückkommen.') }}</div></div>
            </div>
        @else
            @if($run && $run->status === 'done' && $run->result)
                @if($run->result['suggestions'])
                    @php $company = (bool) $run->profile->employee; @endphp
                    <form method="post" action="/assistant/{{ $run->id }}/apply" class="card" x-data="{ count: 0 }" @change="count = $el.querySelectorAll('input[name=\'take[]\']:checked').length">@csrf
                        <h2 class="mb-1">{{ __('Das habe ich gefunden') }}</h2>
                        <p class="mb-4 text-sm text-muted">{{ __('Hake nur an, was wirklich zu dir gehört. Den Text kannst du vorher ändern.') }}</p>
                        @foreach($run->result['suggestions'] as $i => $s)
                            <div class="mb-3 rounded-xl border border-line p-3">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="checkbox" name="take[]" value="{{ $i }}" class="h-4 w-4 accent-[var(--primary)]">
                                    <span class="badge">{{ __(\App\Services\ProfileAssistant::KINDS[$s['kind']]) }}</span>
                                    <b class="min-w-0 flex-1 truncate">{{ $s['title'] }}</b>
                                    <span class="text-xs text-muted">{{ __('Das bin ich') }}</span>
                                </label>
                                @if($s['text'] !== '' || $s['kind'] !== 'link')
                                    <textarea class="input mt-2" name="text[{{ $i }}]" rows="{{ $s['kind'] === 'about' ? 5 : 2 }}" maxlength="900" aria-label="{{ __('Text') }}">{{ $s['text'] }}</textarea>
                                @endif
                                @if($s['url'])<div class="mt-2 break-all text-sm">{{ $s['url'] }}</div>@endif
                                <div class="mt-2 text-xs text-muted">
                                    <i class="bx bx-search-alt"></i> {{ __('Quelle') }}: <a class="break-all text-primary" href="{{ $s['source'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $s['source'] }}</a>
                                    @if($s['own'])· {{ __('dein Link') }}@endif
                                    @unless($s['checked'])· <span class="text-amber-400">{{ __('Quelle konnte nicht geprüft werden') }}</span>@endunless
                                </div>
                            </div>
                        @endforeach
                        @if($company)<p class="mb-3 text-sm text-muted"><i class="bx bx-info-circle"></i> {{ __('Auf deiner Firmenseite ist das Übernommene sofort sichtbar und ersetzt deinen Text unter «Über mich».') }}</p>@endif
                        <div class="flex flex-wrap gap-2">
                            <button class="btn btn-primary" :disabled="count === 0"><i class="bx bx-check"></i> {{ __('Ausgewähltes übernehmen') }}</button>
                        </div>
                    </form>
                @else
                    <div class="card text-sm">{{ __('Nichts gefunden, das sich sicher dir zuordnen lässt. Gib einen weiteren eigenen Link oder eine genauere Angabe an.') }}</div>
                @endif
                <form method="post" action="/assistant/{{ $run->id }}">@csrf @method('DELETE')<button class="btn btn-sm"><i class="bx bx-trash"></i> {{ __('Funde verwerfen') }}</button></form>
            @elseif($run && in_array($run->status, ['failed', 'queued', 'running'], true))
                <div class="card !border-red-400/50 text-sm"><i class="bx bx-error"></i> {{ __('Die letzte Suche ist fehlgeschlagen. Sie zählt nicht zu deinem Kontingent.') }}</div>
            @endif

            <form method="post" action="/assistant" class="card">@csrf
                <h2 class="mb-1">{{ __('Inhalte vorschlagen lassen') }}</h2>
                <p class="mb-4 text-sm text-muted">{{ __('Der Assistent sucht, was öffentlich über dich zu finden ist. Nichts kommt ohne deine Auswahl auf deine Seite.') }}</p>
                @if($targets->count() > 1)
                    <x-field name="profile_id" type="select" :label="__('Für welche Seite')" :value="$profile->id" :options="$targets->mapWithKeys(fn ($p) => [$p->id => $p->title.' (/'.$p->path().')'])->all()" />
                @else
                    <input type="hidden" name="profile_id" value="{{ $profile->id }}">
                @endif
                <div class="mb-3"><span class="label">{{ __('Gesucht wird nach') }}</span><div class="font-medium">{{ $name }}</div>
                    <div class="text-xs text-muted">{{ $bound ? __('Dieser Name ist fest mit dem Assistenten verbunden.') : __('Der Name deines Kontos. Nach der ersten Suche bleibt er fest.') }}</div>
                    @error('name')<div class="text-sm text-red-400">{{ $message }}</div>@enderror
                </div>
                <x-field name="links" type="textarea" rows="3" :label="__('Deine Links (je einer pro Zeile, höchstens 5)')" placeholder="https://github.com/…" />
                <x-field name="hint" :label="__('Zur Unterscheidung von Namensvettern (Beruf, Firma oder Region)')" maxlength="120" />
                @unless(auth()->user()->ai_consented_at)
                    <label class="mb-3 flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" class="mt-1 accent-[var(--primary)]" required>
                        <span>{{ __('Ich suche nur nach mir selbst und bin einverstanden, dass mein Name, meine Angaben und die gefundenen Seiten an den KI-Dienst (:host) gehen.', ['host' => $host]) }}</span></label>
                @endunless
                @error('limit')<p class="mb-2 text-sm text-red-400">{{ $message }}</p>@enderror
                <button class="btn btn-primary" @disabled($remaining === 0)><i class="bx bx-search-alt"></i> {{ __('Suche starten') }}</button>
                @if($remaining !== null)<span class="ml-2 text-sm text-muted">{{ __('Noch :n in diesem Monat', ['n' => $remaining]) }}</span>@endif
            </form>
        @endif
    </div>
</x-layout>
