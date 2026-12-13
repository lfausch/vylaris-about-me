<x-layout :title="__('Tarife')">
    @include('admin.nav')
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach($plans as $p)@include('partials.plan-form', ['plan' => $p, 'action' => '/admin/plans/'.$p->id])@endforeach
        @include('partials.plan-form', ['plan' => new \App\Models\Plan, 'action' => '/admin/plans'])
    </div>
</x-layout>
