<style>body{font-family:DejaVu Sans,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse;margin-top:30px}td,th{border-bottom:1px solid #ddd;padding:8px;text-align:left}</style>
<h1>{{ __('Rechnung') }} {{ $invoice->number }}</h1>
<p><b>{{ $brand['name'] }}</b><br>{!! nl2br(e($brand['imprint'])) !!}</p>
<p>{{ __('An') }}: {{ $customer }}<br>{{ __('Datum') }}: {{ $invoice->created_at->format('d.m.Y') }}</p>
<table><tr><th>{{ __('Position') }}</th><th>{{ __('Betrag') }}</th></tr><tr><td>{{ $invoice->description }}</td><td>{{ money($invoice->amount, $invoice->currency) }}</td></tr></table>
<p>{{ __('Status') }}: {{ __($invoice->status) }}</p>
