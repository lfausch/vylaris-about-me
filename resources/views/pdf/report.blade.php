<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse;margin-bottom:14px}td,th{border-bottom:1px solid #ddd;padding:3px;text-align:left}h1{font-size:18px}</style>
<h1>Analytics {{ $from->format('d.m.Y') }} – {{ $to->format('d.m.Y') }}</h1>
<table><tr><th>{{ __('Aufrufe') }}</th><th>{{ __('Besucher') }}</th><th>{{ __('Klicks') }}</th><th>{{ __('Conversions') }}</th><th>CTR</th></tr>
<tr><td>{{ $report['views'] }}</td><td>{{ $report['visitors'] }}</td><td>{{ $report['clicks'] }}</td><td>{{ $report['conversions'] }}</td><td>{{ $report['ctr'] }} %</td></tr></table>
@foreach(['referrers' => 'Referrer', 'sources' => 'Traffic-Quellen', 'countries' => 'Länder', 'devices' => 'Geräte', 'browsers' => 'Browser', 'campaigns' => 'Kampagnen'] as $key => $label)
    @if($report[$key])<table><tr><th>{{ __($label) }}</th><th></th></tr>@foreach($report[$key] as $name => $total)<tr><td>{{ $name }}</td><td>{{ $total }}</td></tr>@endforeach</table>@endif
@endforeach
