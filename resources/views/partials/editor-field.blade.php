{{-- One field of a block. $obj, $key and $def are Alpine expressions. --}}
<div class="mb-3">
    <span class="label" x-show="{{ $def }}[0] !== 'bool'" x-text="{{ $def }}[1]"></span>
    <template x-if="['text','url','link','email','number'].includes({{ $def }}[0]) && {{ $key }} !== 'icon'">
        <input class="input" :type="{{ $def }}[0] === 'number' ? 'number' : {{ $def }}[0] === 'email' ? 'email' : 'text'" :inputmode="['url','link'].includes({{ $def }}[0]) ? 'url' : null"
            :placeholder="['url','link'].includes({{ $def }}[0]) ? 'https://' : ''" x-model="{{ $obj }}[{{ $key }}]" :aria-label="{{ $def }}[1]">
    </template>
    <template x-if="{{ $key }} === 'icon'">
        <div x-data="{ open: false }">
            <button type="button" class="btn btn-sm" @click="open = !open"><i class="bx" :class="{{ $obj }}[{{ $key }}] || 'bx-plus'"></i> <span x-text="{{ $obj }}[{{ $key }}] ? @js(__('Ändern')) : @js(__('Icon wählen'))"></span></button>
            <div x-show="open" x-cloak class="mt-2 flex flex-wrap gap-1">
                <button type="button" class="btn btn-sm" @click="{{ $obj }}[{{ $key }}] = ''; open = false">{{ __('Ohne') }}</button>
                <template x-for="icon in icons" :key="icon"><button type="button" class="btn btn-sm" :class="{{ $obj }}[{{ $key }}] === icon && 'btn-primary'" @click="{{ $obj }}[{{ $key }}] = icon; open = false" :aria-label="icon"><i class="bx text-lg" :class="icon"></i></button></template>
            </div>
        </div>
    </template>
    <template x-if="{{ $def }}[0] === 'datetime'"><input class="input" type="datetime-local" x-model="{{ $obj }}[{{ $key }}]" :aria-label="{{ $def }}[1]"></template>
    <template x-if="['textarea','markdown','code'].includes({{ $def }}[0])"><textarea class="input" :class="{{ $def }}[0] === 'code' && 'font-mono'" rows="4" x-model="{{ $obj }}[{{ $key }}]" :aria-label="{{ $def }}[1]"></textarea></template>
    <template x-if="{{ $def }}[0] === 'bool'"><label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="{{ $obj }}[{{ $key }}]" class="accent-[var(--primary)]"><span x-text="{{ $def }}[1]"></span></label></template>
    <template x-if="{{ $def }}[0] === 'select'">
        <div class="flex flex-wrap gap-1" role="radiogroup" :aria-label="{{ $def }}[1]">
            <template x-for="o in {{ $def }}[2]" :key="o"><button type="button" role="radio" class="btn btn-sm" :aria-checked="{{ $obj }}[{{ $key }}] === o" :class="{{ $obj }}[{{ $key }}] === o && 'btn-primary'" @click="{{ $obj }}[{{ $key }}] = o" x-text="optionLabel(o)"></button></template>
        </div>
    </template>
    <template x-if="{{ $def }}[0] === 'media'">
        <div x-data="{ open: false }">
            <div class="flex flex-wrap items-center gap-2">
                <template x-if="isImage({{ $obj }}[{{ $key }}])"><img :src="`/media/${ {{ $obj }}[{{ $key }}] }?thumb=1`" alt="" class="h-14 w-14 rounded-xl border border-line object-cover"></template>
                <template x-if="{{ $obj }}[{{ $key }}] && !isImage({{ $obj }}[{{ $key }}])"><span class="text-sm" x-text="mediaName({{ $obj }}[{{ $key }}])"></span></template>
                <label class="btn btn-sm cursor-pointer"><i class="bx bx-upload"></i> {{ __('Hochladen') }}<input type="file" class="sr-only" accept="image/*,audio/*,video/*,application/pdf" @change="upload($event, {{ $obj }}, {{ $key }})"></label>
                <button type="button" class="btn btn-sm" x-show="media.length" @click="open = !open"><i class="bx bx-images"></i> {{ __('Auswählen') }}</button>
                <button type="button" class="btn btn-sm" x-show="{{ $obj }}[{{ $key }}]" @click="{{ $obj }}[{{ $key }}] = ''" aria-label="{{ __('Entfernen') }}"><i class="bx bx-x"></i></button>
            </div>
            <div x-show="open" x-cloak class="mt-2 flex max-h-40 flex-wrap gap-2 overflow-y-auto">
                <template x-for="m in media" :key="m.uuid">
                    <button type="button" class="h-14 w-14 cursor-pointer overflow-hidden rounded-xl border border-line text-[10px]" :title="m.name" @click="{{ $obj }}[{{ $key }}] = m.uuid; open = false">
                        <template x-if="m.mime.startsWith('image/')"><img :src="`/media/${m.uuid}?thumb=1`" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!m.mime.startsWith('image/')"><span x-text="m.name"></span></template>
                    </button>
                </template>
            </div>
        </div>
    </template>
</div>
