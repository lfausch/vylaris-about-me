<form method="post" action="/company/basics" class="card">@csrf @method('PUT')
    <h2 class="mb-1">{{ __('Angaben zur Firma') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Diese Angaben stehen auf der Firmenseite. Adresse und Website erscheinen auch auf den persönlichen Seiten.') }}</p>
    <x-field name="name" :label="__('Name')" :value="$company->name" required />
    <x-field name="description" type="textarea" :label="__('Beschreibung')" :value="$settings['description']" />
    <x-field name="website" :label="__('Website')" :value="$settings['website']" placeholder="https://firma.ch" />
    <details class="mb-3" @if(! $wizard || $errors->hasAny(['type', 'slug', 'email', 'phone', 'address'])) open @endif>
        <summary class="mb-2 cursor-pointer text-sm text-muted"><i class="bx bx-dots-horizontal-rounded"></i> {{ __('Kontakt, Adresse und Art') }}</summary>
    <div class="grid gap-x-3 sm:grid-cols-2"><x-field name="email" type="email" :label="__('E-Mail')" :value="$settings['email']" /><x-field name="phone" :label="__('Telefon')" :value="$settings['phone']" /></div>
    <x-field name="address" type="textarea" rows="2" :label="__('Postadresse')" :value="$settings['address']" />
    @if($company->approved_at)
        <div class="mb-3"><div class="label">{{ __('Adresse') }}</div><code>{{ url($company->slug) }}</code><p class="mt-1 text-xs text-muted">{{ __('Nach der Freischaltung bleibt die Adresse fest, damit gedruckte Links gültig bleiben.') }}</p></div>
    @else
        <x-field name="slug" :label="__('Adresse nach :prefix', ['prefix' => url('/').'/'])" :value="$company->slug" required />
    @endif
    <div class="mb-3"><label class="label" for="company-type">{{ __('Art') }}</label>
        <select class="input" id="company-type" name="type">
            @foreach(['company' => 'Unternehmen', 'club' => 'Verein'] as $value => $label)<option value="{{ $value }}" @selected(old('type', $company->type) === $value)>{{ __($label) }}</option>@endforeach
        </select>
    </div>
    </details>
    @include('company.partials.submit')
</form>
