@php
    $menu = app(\App\Services\Navigation::class);
    $showPlan = $organization && app(\App\Services\Access::class)->allows(auth()->user(), $organization, 'billing.manage') && $menu->billing($organization);
@endphp
@if($showPlan)
    <div class="mb-4 flex flex-wrap gap-2">
        <a class="btn btn-sm {{ request()->is('account*') ? 'btn-primary' : '' }}" href="/account"><i class="bx bx-user"></i> {{ __('Konto') }}</a>
        <a class="btn btn-sm {{ request()->is('account*') ? '' : 'btn-primary' }}" href="/billing"><i class="bx bx-credit-card"></i> {{ __('Tarif und Rechnungen') }}</a>
    </div>
@endif
