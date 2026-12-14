{{-- The page as visitors see it, scaled into the column. Reloads on "preview-reload". --}}
<div x-data="preview" @preview-reload.window="reload()" class="lg:sticky lg:top-4">
    <div class="mb-2 flex items-center justify-center gap-1">
        <button type="button" class="btn btn-sm" :class="device === 'mobile' && 'btn-primary'" @click="set('mobile')"><i class="bx bx-mobile"></i> {{ __('Smartphone') }}</button>
        <button type="button" class="btn btn-sm" :class="device === 'desktop' && 'btn-primary'" @click="set('desktop')"><i class="bx bx-desktop"></i> {{ __('Desktop') }}</button>
    </div>
    <div x-ref="stage" class="w-full">
        <div class="mx-auto overflow-hidden border-line bg-black" :class="device === 'mobile' ? 'rounded-[2rem] border-8' : 'rounded-xl border'" :style="`width:${width * scale + (device === 'mobile' ? 16 : 2)}px;height:${height * scale + (device === 'mobile' ? 16 : 2)}px`">
            <iframe x-ref="frame" src="{{ $src }}" class="origin-top-left border-0" :style="`width:${width}px;height:${height}px;transform:scale(${scale})`" title="{{ __('Vorschau') }}"></iframe>
        </div>
    </div>
</div>
