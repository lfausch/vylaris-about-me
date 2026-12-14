<x-layout :title="__('Meine Seite')">
    <x-slot:actions>
        @if(app(\App\Services\ProfileAssistant::class)->targets(auth()->user())->contains('id', $profile->id))<a class="btn btn-sm" href="/assistant?profile={{ $profile->id }}"><i class="bx bx-bot"></i> {{ __('KI-Assistent') }}</a>@endif
        <a class="btn btn-sm" href="/my-page/share"><i class="bx bx-qr"></i> {{ __('Teilen') }}</a>
        <a class="btn btn-sm btn-primary" href="/{{ $profile->path() }}" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> {{ __('Ansehen') }}</a>
    </x-slot:actions>
    @if(! $company->approved_at)<div class="card mb-4 !border-amber-400/50 text-sm"><i class="bx bx-time-five"></i> {{ __(':org ist noch nicht freigeschaltet. Deine Seite ist deshalb noch nicht öffentlich.', ['org' => $company->name]) }}</div>@endif
    <div class="grid gap-4 lg:grid-cols-[1fr_20rem]">
        <form method="post" action="/my-page" enctype="multipart/form-data" class="card">@csrf @method('PUT')
            <h2 class="mb-1">{{ $employee->name }}</h2>
            <p class="mb-3 text-sm text-muted">{{ $company->name }}@if($employee->job_title) · {{ $employee->job_title }}@endif</p>
            @if(! empty($header['avatar']))
                <img src="{{ route('media.show', $header['avatar']) }}?thumb=1" alt="" class="mb-2 h-24 w-24 rounded-full object-cover">
                <x-field name="remove_photo" type="checkbox" :label="__('Foto entfernen')" />
            @endif
            <x-field name="photo" type="file" :label="__('Foto (höchstens 5 MB)')" accept="image/png,image/jpeg,image/webp" />
            <div class="grid gap-x-3 sm:grid-cols-2">
                <x-field name="phone" :label="__('Telefon')" :value="$contact['phone'] ?? ''" />
                <x-field name="email" type="email" :label="__('Öffentliche E-Mail')" :value="$contact['email'] ?? ''" />
            </div>
            @if($settings['mode'] !== 'strict')
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <x-field name="display_name" :label="__('Anzeigename')" :value="$header['display_name'] ?? ''" />
                    <x-field name="location" :label="__('Standort')" :value="$header['location'] ?? ''" />
                </div>
                @if($settings['mode'] === 'suggest')
                    <x-field name="job_title" :label="__('Funktion')" :value="$employee->job_title" />
                    <x-field name="theme_id" type="select" :label="__('Theme')" :value="$profile->theme_id" :options="['' => __('Standard')] + $themes->pluck('name', 'id')->all()" />
                @endif
                <x-field name="about" type="textarea" :label="__('Über mich')" :value="$about" />
                <div class="mb-3" x-data="{ rows: @js(old('links', array_values($ownLinks))) }">
                    <div class="label">{{ __('Eigene Links') }}</div>
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="mb-2 grid gap-2 sm:grid-cols-[1fr_1.4fr_9rem_auto]">
                            <input class="input" :name="`links[${i}][title]`" x-model="row.title" placeholder="{{ __('Titel') }}" aria-label="{{ __('Titel') }}" maxlength="100">
                            <input class="input" :name="`links[${i}][url]`" x-model="row.url" placeholder="https://" aria-label="{{ __('Adresse') }}" maxlength="500">
                            <input class="input" :name="`links[${i}][icon]`" x-model="row.icon" placeholder="bx-globe" aria-label="{{ __('Icon (Boxicons, z. B. bx-globe)') }}" maxlength="40">
                            <input type="hidden" :name="`links[${i}][description]`" :value="row.description">
                            <button type="button" class="btn btn-sm btn-danger" @click="rows.splice(i, 1)" aria-label="{{ __('Entfernen') }}"><i class="bx bx-trash"></i></button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-sm" @click="rows.push({ title: '', url: '', icon: '', description: '' })" :disabled="rows.length >= 20"><i class="bx bx-plus"></i> {{ __('Link hinzufügen') }}</button>
                </div>
            @endif
            @if($settings['mode'] === 'locked')
                @include('company.partials.linkchoice', ['chosen' => $employee->link_ids ?? []])
            @endif
            <x-field name="listed" type="checkbox" :label="__('Im Verzeichnis der Firmenseite anzeigen')" :value="$employee->listed" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        <div class="space-y-4">
            <div class="card" x-data="{ copied: false }"><h2 class="mb-2">{{ __('Deine Adresse') }}</h2>
                <code class="block break-all select-all">{{ url($profile->path()) }}</code>
                <button type="button" class="btn btn-sm mt-3" @click="navigator.clipboard.writeText(@js(url($profile->path()))); copied = true"><i class="bx bx-copy"></i> <span x-text="copied ? @js(__('Kopiert')) : @js(__('Adresse kopieren'))"></span></button>
            </div>
            <div class="card"><h2 class="mb-2">{{ __('Letzte 30 Tage') }}</h2>
                <div class="flex justify-between text-sm"><span>{{ __('Aufrufe') }}</span><b>{{ $views }}</b></div>
                <div class="flex justify-between text-sm"><span>{{ __('Klicks') }}</span><b>{{ $clicks }}</b></div>
            </div>
            @if($settings['mode'] !== 'suggest' && $settings['links'])
                <div class="card"><h2 class="mb-2">{{ __('Vorgegeben von :org', ['org' => $company->name]) }}</h2>
                    @foreach($settings['links'] as $link) @if($link['required'])<div class="text-sm"><i class="bx bx-lock-alt text-muted"></i> {{ $link['title'] ?: $link['url'] }}</div>@endif @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layout>
