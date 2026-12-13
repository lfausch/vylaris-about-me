<x-layout :title="__('Automationen')">
    @php $labels = ['condition' => 'Bedingung', 'delay' => 'Warten', 'email' => 'E-Mail an Mitglied', 'webhook' => 'Webhook', 'chat' => 'Slack/Discord', 'notify' => 'In-App-Meldung']; @endphp
    @foreach($automations->push(new \App\Models\Automation(['name' => '', 'trigger' => 'form.submitted', 'steps' => [], 'active' => true])) as $a)
        <div class="card mb-4" x-data="{ open: {{ $a->exists ? 'false' : 'true' }} }">
            <div class="flex flex-wrap items-center gap-2"><h2>{{ $a->name ?: __('Neue Automation') }}</h2>
                @if($a->exists)<span class="badge {{ $a->active ? 'badge-on' : '' }}">{{ $a->active ? __('Aktiv') : __('Aus') }}</span>
                    <button type="button" class="btn btn-sm ml-auto" @click="open = !open"><i class="bx bx-edit"></i> {{ __('Bearbeiten') }}</button>
                    <form method="post" action="/automations/{{ $a->id }}/test">@csrf<button class="btn btn-sm"><i class="bx bx-play"></i> {{ __('Testen') }}</button></form><x-delete :action="'/automations/'.$a->id" />@endif
            </div>
            <form method="post" action="/automations{{ $a->exists ? '/'.$a->id : '' }}" x-show="open" x-cloak x-transition class="mt-3" x-data="workflow({{ Js::from($a->steps) }})">@csrf @if($a->exists) @method('PUT') @endif
                <div class="grid gap-2 sm:grid-cols-2"><x-field name="name" :label="__('Name')" :value="$a->name" required />
                    <x-field name="trigger" type="select" :label="__('Auslöser')" :value="$a->trigger" :options="array_map('__', config('platform.events'))" /></div>
                <input type="hidden" name="steps" :value="JSON.stringify(steps)">
                @include('partials.steps', ['list' => 'steps', 'labels' => $labels, 'depth' => 0])
                <x-field name="active" type="checkbox" :label="__('Aktiv')" :value="$a->active" />
                <p class="mb-2 text-xs text-muted">{{ __('Platzhalter in Texten: {name}, {email}, {message}, {profile}') }}</p>
                <button class="btn btn-primary">{{ __('Speichern') }}</button>
            </form>
            @if($a->exists && $a->runs->isNotEmpty())<details class="mt-3 text-xs"><summary>{{ __('Ausführungsprotokoll') }} ({{ $a->runs->count() }})</summary>
                @foreach($a->runs->take(20) as $run)<div class="border-b border-line py-1">{{ dt($run->created_at) }} · <b>{{ __($run->status) }}</b> · @foreach($run->log as $entry){{ $entry['type'] }} {{ $entry['ok'] ? '✓' : '✗ '.($entry['info'] ?? '') }}; @endforeach</div>@endforeach</details>@endif
        </div>
    @endforeach
</x-layout>
