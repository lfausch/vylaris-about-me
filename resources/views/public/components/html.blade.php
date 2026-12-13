{{-- No allow-scripts and no allow-same-origin: the document runs with an opaque origin. --}}
<iframe class="sandbox" sandbox="allow-popups" referrerpolicy="no-referrer" style="height: {{ max(40, min(2000, (int) ($c['height'] ?: 240))) }}px" title="{{ __('Eigener Inhalt') }}"
    srcdoc="{{ '<!doctype html><meta charset=utf-8><meta http-equiv=Content-Security-Policy content="default-src \'none\'; style-src \'unsafe-inline\'; img-src https: data:"><base target=_blank><style>body{margin:0;font-family:system-ui;color:'.$theme['text'].'}'.$c['css'].'</style>'.$c['html'] }}"></iframe>
