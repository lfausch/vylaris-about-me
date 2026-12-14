{{-- A list inside a block (links, channels, opening hours …). --}}
<div class="mb-3">
    <span class="label" x-text="field[1]"></span>

    <template x-if="c.type === 'links'">
        <div class="mb-2 flex gap-2">
            <input class="input" inputmode="url" x-ref="quick" placeholder="{{ __('Adresse einfügen, z. B. instagram.com/name') }}" aria-label="{{ __('Neuer Link') }}" @keydown.enter.prevent="addLink(c, $refs.quick)">
            <button type="button" class="btn btn-primary shrink-0" @click="addLink(c, $refs.quick)"><i class="bx bx-plus"></i> {{ __('Hinzufügen') }}</button>
        </div>
    </template>
    <template x-if="c.type === 'social'">
        <div class="mb-2 flex flex-wrap gap-1">
            <template x-for="platform in field[2].platform[2]" :key="platform">
                <button type="button" class="btn btn-sm" @click="addChannel(c, platform)" :title="platformName(platform)" :aria-label="platformName(platform)"><i class="bx text-lg" :class="platform === 'custom' ? 'bx-link' : 'bxl-' + platform"></i></button>
            </template>
        </div>
    </template>

    <template x-for="(row, i) in c.config[name]" :key="i">
        <div class="mb-2 rounded-xl border border-line p-3" x-data="{ more: false }">
            <div class="mb-2 flex items-center gap-1">
                <template x-if="c.type === 'social'"><i class="bx text-xl text-primary" :class="row.platform === 'custom' ? 'bx-link' : 'bxl-' + row.platform"></i></template>
                <b class="min-w-0 flex-1 truncate text-sm" x-text="rowTitle(c, row, i)"></b>
                <template x-if="'active' in field[2]"><button type="button" class="btn btn-sm" @click="row.active = !row.active" :aria-label="row.active ? @js(__('Ausblenden')) : @js(__('Einblenden'))"><i class="bx" :class="row.active ? 'bx-show' : 'bx-hide'"></i></button></template>
                <button type="button" class="btn btn-sm" :disabled="i === 0" @click="move(c.config[name], i, -1)" aria-label="{{ __('Nach oben') }}"><i class="bx bx-up-arrow-alt"></i></button>
                <button type="button" class="btn btn-sm" :disabled="i === c.config[name].length - 1" @click="move(c.config[name], i, 1)" aria-label="{{ __('Nach unten') }}"><i class="bx bx-down-arrow-alt"></i></button>
                <button type="button" class="btn btn-sm" @click="c.config[name].splice(i, 1)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button>
            </div>
            <template x-for="key in rowFields(c, name, true)" :key="key">
                <div x-data="{ get sub() { return schema[c.type].fields[name][2][key] } }">@include('partials.editor-field', ['obj' => 'row', 'key' => 'key', 'def' => 'sub'])</div>
            </template>
            <template x-if="rowFields(c, name, false).length">
                <button type="button" class="cursor-pointer text-xs text-muted" @click="more = !more" :aria-expanded="more"><i class="bx" :class="more ? 'bx-chevron-up' : 'bx-chevron-down'"></i> {{ __('Mehr Optionen') }}</button>
            </template>
            <div x-show="more" x-cloak class="mt-2">
                <template x-for="key in rowFields(c, name, false)" :key="key">
                    <div x-data="{ get sub() { return schema[c.type].fields[name][2][key] } }">@include('partials.editor-field', ['obj' => 'row', 'key' => 'key', 'def' => 'sub'])</div>
                </template>
            </div>
        </div>
    </template>
    <template x-if="c.type !== 'links' && c.type !== 'social'">
        <button type="button" class="btn btn-sm" @click="addRow(c, name)"><i class="bx bx-plus"></i> {{ __('Eintrag') }}</button>
    </template>
</div>
