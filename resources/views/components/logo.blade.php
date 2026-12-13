<span class="flex items-center gap-2 font-semibold tracking-tight">
    @if(! empty($brand['logo']))
        <img src="{{ asset('storage/'.$brand['logo']) }}" alt="" class="h-8 w-auto">
    @else
        <i class="bx bx-hive text-2xl text-primary"></i>
    @endif
    <span>{{ $brand['name'] ?? config('platform.branding.name') }}</span>
</span>
