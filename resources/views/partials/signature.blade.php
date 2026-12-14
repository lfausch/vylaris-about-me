{{-- E-mail signature. Tables and inline styles only, because that is what mail programs understand. --}}
@php
    $domain = fn (string $address) => preg_replace('#^https?://(www\.)?#', '', rtrim($address, '/'));
    $font = "font-family:'Segoe UI',Helvetica,Arial,sans-serif";
    $lines = array_filter([
        $phone ? ['T', $phone, 'tel:'.preg_replace('/[^+0-9]/', '', $phone), 'phone'] : null,
        $email ? ['E', $email, 'mailto:'.$email, 'email'] : null,
        $website ? ['W', $domain($website), $website, 'website'] : null,
    ]);
@endphp
<div class="card lg:col-span-2" x-data="{ style: 'modern', photo: true, logo: true, address: true, copied: '' }">
    <h2 class="mb-3"><i class="bx bx-pen"></i> {{ __('E-Mail-Signatur') }}</h2>
    <div class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-2">
        <div class="flex gap-1">
            @foreach(['modern' => 'Modern', 'compact' => 'Kompakt', 'card' => 'Mit Logo oben'] as $key => $label)
                <button type="button" class="btn btn-sm" :class="style === '{{ $key }}' && 'btn-primary'" @click="style = '{{ $key }}'; copied = ''">{{ __($label) }}</button>
            @endforeach
        </div>
        @if($photo)<label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="photo" class="accent-[var(--primary)]"> {{ __('Foto') }}</label>@endif
        @if($logo)<label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="logo" class="accent-[var(--primary)]"> {{ __('Logo') }}</label>@endif
        @if($address)<label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="address" class="accent-[var(--primary)]"> {{ __('Anschrift') }}</label>@endif
    </div>

    <div class="overflow-x-auto rounded-xl bg-white p-5" style="color:#111827">
        <div x-ref="signature">
            {{-- Modern: photo, coloured line, details --}}
            <div x-show="style === 'modern'">
                <table cellpadding="0" cellspacing="0" border="0" style="{{ $font }};font-size:13px;line-height:1.55;color:#374151;border-collapse:collapse">
                    <tr>
                        @if($photo)<td x-show="photo" style="padding:0 16px 0 0;vertical-align:middle"><img src="{{ $photo }}" alt="" width="80" height="80" style="display:block;width:80px;height:80px;border-radius:40px;object-fit:cover"></td>@endif
                        <td style="border-left:3px solid {{ $color }};padding:2px 0 2px 16px;vertical-align:middle">
                            <span style="font-size:16px;font-weight:bold;color:#111827">{{ $name }}</span><br>
                            @if($jobTitle)<span style="color:{{ $color }};font-weight:600">{{ $jobTitle }}</span>@endif
                            @if($jobTitle && $company)<span style="color:#9ca3af"> | </span>@endif
                            @if($company)<span>{{ $company->name }}</span>@endif
                            @if($jobTitle || $company)<br>@endif
                            <span style="font-size:6px;line-height:10px">&nbsp;</span><br>
                            @foreach($lines as [$short, $text, $link])<span style="color:#9ca3af">{{ $short }}</span>&nbsp;&nbsp;<a href="{{ $link }}" style="color:#374151;text-decoration:none">{{ $text }}</a><br>@endforeach
                            @if($address)<span x-show="address" style="color:#6b7280">{{ str_replace("\n", ', ', str_replace("\r", '', $address)) }}<br></span>@endif
                            <a href="{{ $signatureUrl }}" style="color:{{ $color }};font-weight:600;text-decoration:none">{{ $domain($url) }} &#8250;</a>
                            @if($logo)<div x-show="logo" style="padding-top:10px"><img src="{{ $logo }}" alt="{{ $company->name }}" height="36" style="display:block;height:36px;width:auto"></div>@endif
                        </td>
                    </tr>
                </table>
            </div>
            {{-- Compact: three lines, for replies --}}
            <div x-show="style === 'compact'" style="display: none">
                <table cellpadding="0" cellspacing="0" border="0" style="{{ $font }};font-size:13px;line-height:1.6;color:#374151;border-collapse:collapse">
                    <tr><td>
                        <span style="font-weight:bold;color:#111827">{{ $name }}</span>@if($jobTitle)<span style="color:#6b7280">, {{ $jobTitle }}</span>@endif @if($company)<span style="color:#9ca3af"> | </span><span style="color:{{ $color }};font-weight:600">{{ $company->name }}</span>@endif<br>
                        @foreach($lines as [$short, $text, $link])<a href="{{ $link }}" style="color:#374151;text-decoration:none">{{ $text }}</a><span style="color:#9ca3af"> &middot; </span>@endforeach<a href="{{ $signatureUrl }}" style="color:{{ $color }};text-decoration:none">{{ $domain($url) }}</a>
                        @if($address)<span x-show="address" style="color:#9ca3af"><br>{{ str_replace("\n", ', ', str_replace("\r", '', $address)) }}</span>@endif
                    </td></tr>
                </table>
            </div>
            {{-- Card: logo first, then the person --}}
            <div x-show="style === 'card'" style="display: none">
                <table cellpadding="0" cellspacing="0" border="0" width="380" style="{{ $font }};font-size:13px;line-height:1.55;color:#374151;border-collapse:collapse;width:380px">
                    @if($logo)<tr x-show="logo"><td style="padding:0 0 10px 0"><img src="{{ $logo }}" alt="{{ $company->name }}" height="44" style="display:block;height:44px;width:auto"></td></tr>@endif
                    <tr><td style="border-top:3px solid {{ $color }};padding:12px 0 0 0">
                        <table cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse"><tr>
                            @if($photo)<td x-show="photo" style="padding:0 12px 0 0;vertical-align:top"><img src="{{ $photo }}" alt="" width="56" height="56" style="display:block;width:56px;height:56px;border-radius:28px;object-fit:cover"></td>@endif
                            <td style="vertical-align:top;{{ $font }};font-size:13px">
                                <span style="font-size:15px;font-weight:bold;color:#111827">{{ $name }}</span><br>
                                @if($jobTitle)<span style="color:#6b7280">{{ $jobTitle }}</span><br>@endif
                                @if($company){{ $company->name }}<br>@endif
                            </td>
                        </tr></table>
                        <div style="padding-top:8px">
                            @foreach($lines as [$short, $text, $link])<a href="{{ $link }}" style="color:#374151;text-decoration:none">{{ $text }}</a><br>@endforeach
                            @if($address)<span x-show="address" style="color:#6b7280">{{ str_replace("\n", ', ', str_replace("\r", '', $address)) }}<br></span>@endif
                        </div>
                        <div style="padding-top:10px"><a href="{{ $signatureUrl }}" style="display:inline-block;background:{{ $color }};color:#ffffff;font-weight:600;text-decoration:none;padding:6px 14px;border-radius:14px">{{ __('Meine Seite') }} &#8250;</a></div>
                    </td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-primary" @click="copyRich($refs.signature); copied = 'rich'"><i class="bx" :class="copied === 'rich' ? 'bx-check' : 'bx-copy'"></i> <span x-text="copied === 'rich' ? @js(__('Kopiert')) : @js(__('Signatur kopieren'))"></span></button>
        <button type="button" class="btn btn-sm" @click="copyHtml($refs.signature); copied = 'html'"><i class="bx" :class="copied === 'html' ? 'bx-check' : 'bx-code-alt'"></i> <span x-text="copied === 'html' ? @js(__('Kopiert')) : @js(__('Als HTML kopieren'))"></span></button>
    </div>
    <details class="mt-3 text-sm text-muted">
        <summary class="cursor-pointer">{{ __('So fügst du sie ein') }}</summary>
        <ul class="mt-2 space-y-1">
            <li><b>Outlook:</b> {{ __('Einstellungen, E-Mail, Verfassen und antworten: neue Signatur anlegen und einfügen.') }}</li>
            <li><b>Gmail:</b> {{ __('Einstellungen, Allgemein, Signatur: neu erstellen und einfügen.') }}</li>
            <li><b>Apple Mail:</b> {{ __('Einstellungen, Signaturen: hinzufügen, einfügen und «Immer meine Standardschrift» abwählen.') }}</li>
            <li><b>Thunderbird:</b> {{ __('«Als HTML kopieren», in den Konto-Einstellungen «Signatur als HTML» aktivieren und einfügen.') }}</li>
        </ul>
    </details>
    @if(! $photo)<p class="mt-2 text-xs text-muted">{{ __('Ein Foto erscheint, sobald deine Seite eines hat und veröffentlicht ist.') }}</p>@endif
</div>
