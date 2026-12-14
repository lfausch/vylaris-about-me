<style>
    .business-card { width: 85mm; height: 55mm; background: #fff; color: #111827; padding: 5mm; box-sizing: border-box; display: flex; gap: 4mm; overflow: hidden; font-family: Arial, Helvetica, sans-serif; line-height: 1.35; }
    .business-card svg { width: 24mm; height: 24mm; display: block; }
</style>
<div class="business-card" style="border-left:3mm solid {{ $color }}">
    <div style="flex:1;min-width:0;display:flex;flex-direction:column">
        @if($logo)<img src="{{ $logo }}" alt="" style="height:10mm;width:auto;max-width:30mm;object-fit:contain;align-self:flex-start;margin-bottom:2mm">@endif
        <div style="font-size:12pt;font-weight:bold">{{ $name }}</div>
        <div style="font-size:8pt;color:#4b5563">{{ $jobTitle }}</div>
        <div style="margin-top:auto;font-size:7.5pt;overflow-wrap:anywhere">
            @if($company)<div style="font-weight:bold">{{ $company->name }}</div>@endif
            @if($phone)<div>{{ $phone }}</div>@endif
            @if($email)<div>{{ $email }}</div>@endif
            <div>{{ preg_replace('#^https?://#', '', $url) }}</div>
        </div>
    </div>
    <div style="align-self:flex-end">{!! $qrSvg !!}</div>
</div>
