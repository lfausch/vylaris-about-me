<x-layout :title="__('Plugin-Prüfung')">
    @forelse($plugins as $p)<div class="card mb-3"><div class="flex flex-wrap items-center gap-2"><b>{{ $p->name }}</b><span class="badge">{{ $p->slug }} {{ $p->version }}</span><span class="badge {{ $p->status === 'approved' ? 'badge-on' : '' }}">{{ __($p->status) }}</span>
        <form method="post" action="/admin/plugins/{{ $p->id }}" class="ml-auto flex gap-1">@csrf @method('PUT')<button class="btn btn-sm" name="status" value="approved">{{ __('Freigeben') }}</button><button class="btn btn-sm btn-danger" name="status" value="rejected">{{ __('Ablehnen') }}</button></form></div>
        <details class="mt-2 text-xs"><summary>{{ __('Manifest') }}</summary><pre class="overflow-x-auto">{{ json_encode($p->manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details></div>
    @empty<x-empty class="card" icon="bx-extension" :title="__('Keine Einreichungen')">{{ __('Eingereichte Plugins erscheinen hier zur Prüfung.') }}</x-empty>@endforelse
</x-layout>
