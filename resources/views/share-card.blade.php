<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>{{ $name }}</title>
    <style>
        @page { size: 85mm 55mm; margin: 0; }
        html, body { margin: 0; padding: 0; background: #fff; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    </style>
</head>
<body>
    @include('partials.business-card')
    <script nonce="{{ csp_nonce() }}">window.addEventListener('load', () => window.print());</script>
</body>
</html>
