{{-- Standalone on purpose: an error page must not depend on the asset build or the session. --}}
@php
    $icons = [
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'gone' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'gauge' => '<path d="M4 18a8 8 0 1 1 16 0"/><path d="m12 18 4-6"/>',
        'warning' => '<path d="M12 4 2.5 20h19z"/><path d="M12 10v4M12 17h.01"/>',
        'wrench' => '<path d="M14.5 6.5a4 4 0 0 0 5 5L11 20a2.1 2.1 0 0 1-3-3z"/><path d="M14.5 6.5 17 4"/>',
    ];
    $retry = isset($exception) && method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>{{ $code }} · {{ $title }}</title>
    <style>
        :root { --bg: #070b12; --panel: #0e1521; --line: rgba(148,184,204,.18); --text: #e6f1f5; --muted: #8aa0ad; --primary: #22d3ee; --on: #05242b; color-scheme: dark; }
        @media (prefers-color-scheme: light) { :root { --bg: #f4f7f9; --panel: #fff; --line: rgba(15,45,60,.16); --text: #0f1d26; --muted: #566a76; --primary: #0e7490; --on: #fff; color-scheme: light; } }
        * { box-sizing: border-box; } body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: var(--bg); color: var(--text); font: 16px/1.5 system-ui, 'Segoe UI', Roboto, sans-serif; }
        main { width: min(30rem, 100%); padding: 2.2rem 1.6rem; text-align: center; background: var(--panel); border: 1px solid var(--line); border-radius: 1.25rem; animation: rise .4s cubic-bezier(.2,.8,.2,1) both; }
        @keyframes rise { from { opacity: 0; transform: translateY(12px); } }
        .icon { display: grid; place-items: center; width: 3.6rem; height: 3.6rem; margin: 0 auto 1rem; border-radius: 1.1rem; color: var(--primary); background: color-mix(in srgb, var(--primary) 13%, transparent); }
        .icon svg { width: 1.8rem; height: 1.8rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .code { margin: 0; font-size: .8rem; font-weight: 600; letter-spacing: .12em; color: var(--muted); }
        h1 { margin: .2rem 0 .5rem; font-size: 1.5rem; letter-spacing: -.02em; } p { margin: 0; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .6rem; margin-top: 1.5rem; }
        .btn { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem 1rem; border-radius: .8rem; border: 1px solid var(--line); background: transparent; color: var(--text); font: inherit; font-size: .9rem; font-weight: 500; text-decoration: none; cursor: pointer; transition: border-color .2s; }
        .btn:hover { border-color: var(--primary); } .btn.primary { background: var(--primary); border-color: transparent; color: var(--on); font-weight: 600; }
        .btn:disabled { opacity: .55; cursor: not-allowed; } .btn:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .note { margin-top: 1rem; font-size: .85rem; }
        @media (prefers-reduced-motion: reduce) { main { animation: none; } .btn { transition: none; } }
    </style>
</head>
<body>
<main id="main" role="main">
    <div class="icon" aria-hidden="true"><svg viewBox="0 0 24 24">{!! $icons[$icon] ?? $icons['warning'] !!}</svg></div>
    <p class="code">{{ $code }}</p>
    <h1>{{ $title }}</h1>
    <p>{{ $text }}</p>
    <div class="actions">
        @if($reload ?? false)<button type="button" class="btn primary" id="reload" @if($code == 429 && $retry > 0) disabled @endif>{{ __('Seite neu laden') }}</button>@endif
        <a class="btn {{ ($reload ?? false) ? '' : 'primary' }}" href="/">{{ __('Zur Startseite') }}</a>
        <button type="button" class="btn" id="back" hidden>{{ __('Zurück') }}</button>
    </div>
    @if($code == 429 && $retry > 0)<p class="note" id="wait" role="timer" data-seconds="{{ $retry }}">{{ __('Bitte warte :seconds Sekunden.', ['seconds' => $retry]) }}</p>@endif
    @if($code == 503)<p class="note" id="watch" role="status">{{ __('Diese Seite prüft automatisch, ob der Dienst wieder erreichbar ist.') }}</p>@endif
</main>
<script nonce="{{ csp_nonce() }}">
(function () {
    var back = document.getElementById('back'), reload = document.getElementById('reload'), wait = document.getElementById('wait');
    if (back && history.length > 1) { back.hidden = false; back.addEventListener('click', function () { history.back(); }); }
    if (reload) reload.addEventListener('click', function () { location.reload(); });
    if (wait && reload) {
        var left = parseInt(wait.dataset.seconds, 10), label = @json(__('Bitte warte :seconds Sekunden.'));
        var timer = setInterval(function () {
            left -= 1;
            if (left <= 0) { clearInterval(timer); wait.hidden = true; reload.disabled = false; return; }
            wait.textContent = label.replace(':seconds', left);
        }, 1000);
    }
    @if($code == 503)
    // Real check: reload as soon as the health route answers again.
    setInterval(function () {
        fetch('/up', { cache: 'no-store' }).then(function (r) { if (r.ok) location.reload(); }).catch(function () {});
    }, 20000);
    @endif
})();
</script>
</body>
</html>
