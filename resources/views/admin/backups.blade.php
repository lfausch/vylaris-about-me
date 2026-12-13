<x-layout :title="__('Backups')">
    <x-slot:actions><form method="post" action="/admin/backups">@csrf<button class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> {{ __('Backup jetzt erstellen') }}</button></form></x-slot:actions>
    @include('admin.nav')
    <p class="mb-3 text-sm text-muted">{{ __('Backups enthalten Datenbank und Uploads. Die .env-Datei mit dem APP_KEY separat sichern, sonst lassen sich verschlüsselte Werte nicht lesen.') }}</p>
    <div class="card overflow-x-auto !p-0"><table class="table">@forelse($backups as $b)<tr><td>{{ $b->file }}<div class="text-xs text-muted">{{ dt($b->created_at) }} · {{ \Illuminate\Support\Number::fileSize($b->size) }}</div></td><td><span class="badge {{ $b->status === 'complete' ? 'badge-on' : '' }}">{{ __($b->status) }}</span> {{ $b->error }}</td>
        <td><form method="post" action="/admin/backups/{{ $b->id }}" class="flex flex-wrap justify-end gap-1">@csrf<button class="btn btn-sm" name="action" value="verify">{{ __('Prüfen') }}</button><button class="btn btn-sm" name="action" value="download">{{ __('Download') }}</button><button class="btn btn-sm btn-danger" name="action" value="delete">{{ __('Löschen') }}</button>
            <input class="input !w-32 !py-1" name="confirm" placeholder="RESTORE" aria-label="{{ __('Zur Wiederherstellung RESTORE eintippen') }}"><button class="btn btn-sm btn-danger" name="action" value="restore">{{ __('Wiederherstellen') }}</button></form></td></tr>
        @empty<tr><td class="text-muted">{{ __('Noch keine Backups.') }}</td></tr>@endforelse</table></div>
</x-layout>
