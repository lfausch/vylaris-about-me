<?php

if (! function_exists('csp_nonce')) {
    function csp_nonce(): string
    {
        $request = request();
        if (! $request->attributes->has('csp_nonce')) {
            $request->attributes->set('csp_nonce', base64_encode(random_bytes(16)));
        }

        return $request->attributes->get('csp_nonce');
    }
}

if (! function_exists('money')) {
    function money(int $cents, string $currency = 'CHF'): string
    {
        return $currency.' '.\Illuminate\Support\Number::format($cents / 100, 2, locale: app()->getLocale() === 'de' ? 'de_CH' : 'en');
    }
}

if (! function_exists('dt')) {
    /** Date in the viewer's time zone and locale. */
    function dt(mixed $date, bool $time = true): string
    {
        if (! $date) {
            return '–';
        }
        $date = \Carbon\Carbon::parse($date)->setTimezone(auth()->user()?->timezone ?? 'Europe/Zurich');

        return $date->locale(app()->getLocale())->isoFormat($time ? 'L LT' : 'L');
    }
}
