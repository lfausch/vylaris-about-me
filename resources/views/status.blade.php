<x-guest :title="__('Systemstatus')">
    @foreach($services as $name => $ok)<div class="flex justify-between border-b border-line py-2"><span>{{ __($name) }}</span><span class="badge {{ $ok ? 'badge-on' : '!text-red-400' }}">{{ $ok ? __('In Betrieb') : __('Gestört') }}</span></div>@endforeach
</x-guest>
