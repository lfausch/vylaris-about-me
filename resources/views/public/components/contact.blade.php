@if($c['title'])<h2>{{ $c['title'] }}</h2>@endif
@if($c['email'])<p><i class="bx bx-envelope"></i> <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></p>@endif
@if($c['phone'])<p><i class="bx bx-phone"></i> <a href="tel:{{ preg_replace('/[^\d+]/', '', $c['phone']) }}">{{ $c['phone'] }}</a></p>@endif
@if($c['address'])<p style="white-space:pre-line">{{ $c['address'] }}</p>@endif
@if($c['vcard'])<a class="btn" href="/{{ $profile->path() }}/vcard/{{ $uid }}"><i class="bx bx-user-plus"></i> {{ __('Kontakt speichern') }}</a>@endif
@if($c['form'])
    <form method="post" action="/{{ $profile->path() }}/send/{{ $uid }}">
        @include('partials.request-form', ['booking' => false])
    </form>
@endif
