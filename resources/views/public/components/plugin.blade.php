@if(! empty($extra['html']))
    <iframe class="sandbox" sandbox="{{ $extra['script'] ? 'allow-scripts allow-popups' : 'allow-popups' }}" referrerpolicy="no-referrer" style="height:240px" title="Plugin"
        srcdoc="{{ '<!doctype html><meta charset=utf-8><meta http-equiv=Content-Security-Policy content="default-src \'none\'; script-src \'unsafe-inline\'; style-src \'unsafe-inline\'; img-src https: data:"><style>body{margin:0;font-family:system-ui;color:'.$theme['text'].'}</style>'.$extra['html'] }}"></iframe>
@endif
