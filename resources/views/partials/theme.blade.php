<style>
body {
    --t-bg: {{ $design['background'] ?? $theme['bg'] }}; --t-bg2: {{ $design['background2'] ?? $theme['bg2'] }};
    --t-surface: {{ $theme['surface'] }}; --t-text: {{ $theme['text'] }}; --t-muted: {{ $theme['muted'] }};
    --t-primary: {{ $theme['primary'] }}; --t-on-primary: {{ $theme['on_primary'] }}; --t-accent: {{ $theme['accent'] }};
    --t-radius: {{ (int) $theme['radius'] }}px; --t-space: {{ (int) $theme['spacing'] }}px; color-scheme: {{ $theme['mode'] }};
    @if(! empty($design['background_image'])) background: linear-gradient(rgba(0,0,0,.35), rgba(0,0,0,.55)), url("{{ route('media.show', $design['background_image']) }}") center / cover fixed; @endif
}
</style>
