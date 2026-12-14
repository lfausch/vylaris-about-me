{{-- Visual theme choice. $themes carry "locked", $selected is the current id. --}}
<div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
    <label class="theme-tile">
        <input type="radio" name="theme_id" value="" @checked(! $selected)>
        @include('partials.theme-swatch', ['tokens' => config('themes.default')])
        <span>{{ __('Standard') }}</span>
    </label>
    @foreach($themes as $theme)
        <label class="theme-tile {{ $theme->locked && $theme->id !== (int) $selected ? 'locked' : '' }}" @if($theme->locked) title="{{ __('In einem höheren Tarif enthalten') }}" @endif>
            <input type="radio" name="theme_id" value="{{ $theme->id }}" @checked($theme->id === (int) $selected) @disabled($theme->locked && $theme->id !== (int) $selected)>
            @include('partials.theme-swatch', ['tokens' => ($theme->tokens ?? []) + config('themes.default')])
            <span>{{ $theme->name }}</span>
            @if($theme->premium)<em><i class="bx {{ $theme->locked ? 'bx-lock-alt' : 'bxs-star' }}"></i> {{ __('Premium') }}</em>@endif
        </label>
    @endforeach
</div>
