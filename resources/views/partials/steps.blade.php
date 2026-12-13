<div class="mb-3 border-l-2 border-primary/40 pl-3">
    <template x-for="(step, i{{ $depth }}) in {{ $list }}" :key="i{{ $depth }}">
        <div class="toast mb-2 rounded-xl border border-line p-3">
            <div class="mb-2 flex items-center gap-2 text-sm font-semibold"><i class="bx bx-subdirectory-right text-primary"></i>
                <span class="flex-1" x-text="({{ Js::from(array_map('__', $labels)) }})[step.type]"></span>
                <button type="button" class="btn btn-sm btn-danger" @click="{{ $list }}.splice(i{{ $depth }}, 1)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button></div>
            <template x-if="step.type === 'condition'">
                <div>
                    <div class="grid gap-2 sm:grid-cols-3"><input class="input" x-model="step.field" placeholder="{{ __('Feld') }}" aria-label="{{ __('Feld') }}">
                        <select class="input" x-model="step.op" aria-label="{{ __('Vergleich') }}">@foreach(['equals' => 'ist gleich', 'not_equals' => 'ist ungleich', 'contains' => 'enthält', 'greater' => 'grösser als', 'less' => 'kleiner als', 'not_empty' => 'ist ausgefüllt'] as $op => $text)<option value="{{ $op }}" :selected="step.op === '{{ $op }}'">{{ __($text) }}</option>@endforeach</select>
                        <input class="input" x-model="step.value" placeholder="{{ __('Wert') }}" aria-label="{{ __('Wert') }}"></div>
                    @if($depth === 0)
                        <p class="label mt-2">{{ __('Dann') }}</p>@include('partials.steps', ['list' => 'step.then', 'depth' => 1])
                        <p class="label">{{ __('Sonst') }}</p>@include('partials.steps', ['list' => 'step.else', 'depth' => 1])
                    @endif
                </div>
            </template>
            <template x-if="step.type === 'delay'"><input class="input" type="number" min="1" x-model.number="step.minutes" aria-label="{{ __('Minuten') }}"></template>
            <template x-if="step.type === 'email'"><div class="space-y-2"><input class="input" type="email" x-model="step.to" placeholder="{{ __('Empfänger (Mitglied)') }}" aria-label="{{ __('Empfänger') }}"><input class="input" x-model="step.subject" placeholder="{{ __('Betreff') }}" aria-label="{{ __('Betreff') }}"><textarea class="input" x-model="step.body" placeholder="{{ __('Text') }}" aria-label="{{ __('Text') }}"></textarea></div></template>
            <template x-if="step.type === 'webhook' || step.type === 'chat'"><input class="input" type="url" x-model="step.url" placeholder="https://" aria-label="URL"></template>
            <template x-if="step.type === 'chat'"><textarea class="input mt-2" x-model="step.text" placeholder="{{ __('Text') }}" aria-label="{{ __('Text') }}"></textarea></template>
            <template x-if="step.type === 'notify'"><input class="input" x-model="step.title" placeholder="{{ __('Titel') }}" aria-label="{{ __('Titel') }}"></template>
            <template x-if="step.type !== 'condition'"><label class="mt-2 block text-xs text-muted"><input type="checkbox" :checked="step.on_error === 'continue'" @change="step.on_error = $event.target.checked ? 'continue' : 'stop'"> {{ __('Bei Fehler weitermachen') }}</label></template>
        </div>
    </template>
    <div class="flex flex-wrap gap-1">
        @foreach(['condition' => 'Bedingung', 'delay' => 'Warten', 'email' => 'E-Mail', 'webhook' => 'Webhook', 'chat' => 'Slack/Discord', 'notify' => 'In-App-Meldung'] as $type => $text)
            @if($type !== 'condition' || $depth === 0)<button type="button" class="btn btn-sm" @click="{{ $list }}.push(blank('{{ $type }}'))"><i class="bx bx-plus"></i> {{ __($text) }}</button>@endif
        @endforeach
    </div>
</div>
