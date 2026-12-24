<x-layout :title="__('Posteingang')">
    @forelse($submissions as $s)
        <article class="card mb-3">
            <div class="flex flex-wrap items-center gap-2"><h2>{{ $s->data['name'] }}</h2><span class="badge badge-on">{{ $s->kind === 'booking' ? __('Buchung') : __('Kontakt') }}</span><span class="text-xs text-muted">{{ $s->profile->title }} · {{ dt($s->created_at) }}</span><span class="ml-auto"><x-delete :action="'/inbox/'.$s->id" /></span></div>
            <p class="text-sm"><a class="text-primary" href="mailto:{{ $s->data['email'] }}">{{ $s->data['email'] }}</a>@if(! empty($s->data['date'])) · {{ __('Wunschtermin') }}: {{ $s->data['date'] }}@endif</p>
            <p class="mt-2 whitespace-pre-line text-sm">{{ $s->data['message'] }}</p>
        </article>
    @empty
        <x-empty class="card" icon="bx-envelope" :title="__('Noch keine Anfragen')">{{ __('Nachrichten und Buchungen, die über deine Seite eingehen, landen hier.') }}</x-empty>
    @endforelse
    {{ $submissions->links() }}
</x-layout>
