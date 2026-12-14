{{-- Type, name and address of a new company or club. --}}
<div x-data="{ name: @js(old('company_name', '')), slug: @js(old('company_slug', '')), own: @js(old('company_slug') !== null),
    suggest() { if (! this.own) this.slug = this.name.toLowerCase().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').slice(0, 40).replace(/^-+|-+$/g, ''); } }">
    @if($withType ?? true)
        <x-field name="type" type="select" :label="__('Art')" :value="$type ?? 'company'" :options="['company' => __('Unternehmen'), 'club' => __('Verein')]" />
    @endif
    <div class="mb-3"><label class="label" for="company-name">{{ __('Name des Unternehmens oder Vereins') }}</label>
        <input class="input" id="company-name" name="company_name" x-model="name" @input="suggest()" :required="$el.offsetParent !== null" maxlength="100"></div>
    <div class="mb-3"><label class="label" for="company-slug">{{ __('Adresse') }}</label>
        <div class="flex items-center gap-1"><span class="text-xs text-muted">{{ preg_replace('#^https?://#', '', url('/')) }}/</span>
        <input class="input" id="company-slug" name="company_slug" x-model="slug" @input="own = true" :required="$el.offsetParent !== null" maxlength="40" pattern="[a-z0-9][a-z0-9\-]*[a-z0-9]"></div>
        <p class="mt-1 text-xs text-muted">{{ __('Kleinbuchstaben, Zahlen und Bindestriche. Mitarbeitende erhalten Adressen darunter.') }}</p></div>
</div>
