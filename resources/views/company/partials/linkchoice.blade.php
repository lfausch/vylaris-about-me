@php $optional = array_filter($settings['links'], fn ($l) => ! $l['required']); @endphp
@if($optional)
    <fieldset class="mb-3"><legend class="label">{{ __('Zusätzliche Firmen-Links') }}</legend>
        @foreach($optional as $link)
            <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="link_ids[]" value="{{ $link['id'] }}" @checked(in_array($link['id'], $chosen)) class="accent-[var(--primary)]"> {{ $link['title'] ?: $link['url'] }}</label>
        @endforeach
    </fieldset>
@endif
