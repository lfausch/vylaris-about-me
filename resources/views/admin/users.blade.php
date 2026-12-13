<x-layout :title="__('Benutzer')">
    @include('admin.nav')
    <form method="get" class="mb-3 flex gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Suche') }}" aria-label="{{ __('Suche') }}"><button class="btn">{{ __('Suchen') }}</button></form>
    <div class="card overflow-x-auto !p-0"><table class="table">@foreach($users as $u)<tr><td>{{ $u->name }}<div class="text-xs text-muted">{{ $u->email }}</div></td>
        <td>@if($u->is_super_admin)<span class="badge badge-on">Super-Admin</span>@endif @if($u->suspended_at)<span class="badge !text-red-400">{{ __('Gesperrt') }}</span>@endif @if($u->totp_secret)<span class="badge">2FA</span>@endif @if(! $u->email_verified_at)<span class="badge">{{ __('Unbestätigt') }}</span>@endif</td>
        <td>@if(! $u->is(auth()->user()))<form method="post" action="/admin/users/{{ $u->id }}" class="flex justify-end gap-2" data-confirm="{{ __('Wirklich ausführen?') }}">@csrf @method('PUT')<select name="action" class="input !w-48 !py-1" aria-label="{{ __('Aktion') }}">@foreach(['suspend' => 'Sperren', 'unsuspend' => 'Entsperren', 'verify' => 'E-Mail bestätigen', 'reset2fa' => '2FA zurücksetzen', 'promote' => 'Zum Super-Admin', 'demote' => 'Super-Admin entziehen'] as $a => $l)<option value="{{ $a }}">{{ __($l) }}</option>@endforeach</select><button class="btn btn-sm">{{ __('Ausführen') }}</button></form>@endif</td></tr>@endforeach</table></div>
    <div class="mt-2">{{ $users->links() }}</div>
</x-layout>
