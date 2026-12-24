<x-layout :title="__('Zahlungsübersicht')">
    <div class="card overflow-x-auto !p-0"><table class="table">@forelse($invoices as $i)<tr><td>{{ $i->number }}</td><td>{{ $i->organization->name }}</td><td>{{ money($i->amount, $i->currency) }}</td><td>{{ $i->provider }}</td><td><span class="badge {{ $i->status === 'paid' ? 'badge-on' : '' }}">{{ __($i->status) }}</span></td><td>{{ dt($i->created_at, false) }}</td>
        <td class="text-right">@if(in_array($i->status, ['open', 'paid']))<form method="post" action="/admin/billing/{{ $i->id }}" data-confirm="{{ __('Wirklich ausführen?') }}">@csrf @method('PUT')<button class="btn btn-sm" name="action" value="{{ $i->status === 'open' ? 'paid' : 'refund' }}">{{ $i->status === 'open' ? __('Als bezahlt markieren') : __('Rückerstatten') }}</button></form>@endif</td></tr>
        @empty<tr><td colspan="9"><x-empty icon="bx-receipt" :title="__('Noch keine Rechnungen')">{{ __('Rechnungen erscheinen hier, sobald eine Zahlung verbucht wurde.') }}</x-empty></td></tr>@endforelse</table></div>
    <div class="mt-2">{{ $invoices->links() }}</div>
</x-layout>
