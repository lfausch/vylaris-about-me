<x-layout :title="__('Benachrichtigungen')">
    <x-slot:actions><form method="post" action="/notifications/read">@csrf<button class="btn btn-sm">{{ __('Alle gelesen') }}</button></form></x-slot:actions>
    <div class="card mb-4" x-data="notices(0)" x-show="permission === 'default'" x-cloak><p class="mb-2 text-sm">{{ __('Browser-Meldungen zeigen Neues an, solange die Plattform in einem Tab geöffnet ist.') }}</p><button type="button" class="btn btn-sm" @click="ask()">{{ __('Browser-Meldungen erlauben') }}</button></div>
    <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
        <div>
            @forelse($notices as $n)<div class="card mb-2 !p-3 {{ $n->read_at ? 'opacity-60' : 'border-primary/50' }}"><b class="text-sm">{{ $n->title }}</b><p class="text-sm text-muted">{{ $n->body }}</p><span class="text-xs text-muted"><x-time :at="$n->created_at" /> @if($n->mail_status !== 'skipped') · E-Mail: {{ __($n->mail_status) }}@endif</span></div>
            @empty<x-empty class="card" icon="bx-bell-off" :title="__('Keine Benachrichtigungen')">{{ __('Hinweise der Plattform erscheinen hier, sobald es etwas Neues gibt.') }}</x-empty>@endforelse
            {{ $notices->links() }}
        </div>
        <form method="post" action="/notifications/preferences" class="card self-start">@csrf @method('PUT')
            <div class="table-wrap"><table class="table"><tr><th>{{ __('Ereignis') }}</th><th>App</th><th>E-Mail</th></tr>
                @foreach(config('platform.events') as $event => $label)
                    @php $key = str_replace('.', '_', $event); $pref = auth()->user()->notification_prefs[$event] ?? ['app' => true, 'mail' => false]; @endphp
                    <tr><td>{{ __($label) }}</td><td><input type="checkbox" name="app_{{ $key }}" @checked($pref['app']) aria-label="{{ __($label) }} App"></td><td><input type="checkbox" name="mail_{{ $key }}" @checked($pref['mail']) aria-label="{{ __($label) }} E-Mail"></td></tr>
                @endforeach
            </table></div><button class="btn btn-primary mt-3">{{ __('Speichern') }}</button>
        </form>
    </div>
</x-layout>
