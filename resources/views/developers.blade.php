@auth
<x-layout :title="__('Entwicklerportal')">@include('partials.developers')</x-layout>
@else
<x-guest :title="__('Entwicklerportal')" wide>@include('partials.developers')</x-guest>
@endauth
