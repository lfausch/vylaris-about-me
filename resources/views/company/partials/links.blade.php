<form method="post" action="/company/links" class="card" x-data="{ rows: @js(old('links', $settings['links'])),
    add() { this.rows.push({ id: '', title: '', url: '', description: '', icon: '', required: true }); } }">@csrf @method('PUT')
    <h2 class="mb-1">{{ __('Firmen-Links') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Links, die eure Personen übernehmen. Pflicht-Links erscheinen bei allen, die übrigen wählst du pro Person aus. Änderungen wirken sofort auf allen Seiten.') }}</p>
    <template x-for="(row, i) in rows" :key="i">
        <fieldset class="mb-3 rounded-xl border border-line p-3">
            <input type="hidden" :name="`links[${i}][id]`" :value="row.id">
            <div class="grid gap-2 sm:grid-cols-2">
                <input class="input" :name="`links[${i}][title]`" x-model="row.title" placeholder="{{ __('Titel') }}" aria-label="{{ __('Titel') }}" maxlength="100">
                <input class="input" :name="`links[${i}][url]`" x-model="row.url" placeholder="https://" aria-label="{{ __('Adresse') }}" maxlength="500">
                <input class="input" :name="`links[${i}][description]`" x-model="row.description" placeholder="{{ __('Beschreibung') }}" aria-label="{{ __('Beschreibung') }}" maxlength="200">
                <input class="input" :name="`links[${i}][icon]`" x-model="row.icon" placeholder="{{ __('Icon (Boxicons, z. B. bx-globe)') }}" aria-label="{{ __('Icon (Boxicons, z. B. bx-globe)') }}" maxlength="40">
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" :name="`links[${i}][required]`" value="1" x-model="row.required" class="accent-[var(--primary)]"> {{ __('Pflicht für alle') }}</label>
                <span class="ml-auto"></span>
                <button type="button" class="btn btn-sm" @click="rows.splice(i - 1, 0, rows.splice(i, 1)[0])" :disabled="i === 0" aria-label="{{ __('Nach oben') }}"><i class="bx bx-up-arrow-alt"></i></button>
                <button type="button" class="btn btn-sm btn-danger" @click="rows.splice(i, 1)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button>
            </div>
        </fieldset>
    </template>
    <p class="mb-3 text-sm text-muted" x-show="! rows.length">{{ __('Noch keine Links.') }}</p>
    <button type="button" class="btn btn-sm mb-4" @click="add()" :disabled="rows.length >= 30"><i class="bx bx-plus"></i> {{ __('Link hinzufügen') }}</button>
    @include('company.partials.submit')
</form>
