<form method="post" action="{{ $action }}" class="card">@csrf @if($plan->exists && str_starts_with($action, '/admin')) @method('PUT') @endif
    <h2 class="mb-3">{{ $plan->exists ? $plan->name : __('Neuer Tarif') }}</h2>
    <div class="grid grid-cols-2 gap-x-2">
        <x-field name="name" :label="__('Name')" :value="$plan->name" required />
        <x-field name="currency" type="select" :label="__('Währung')" :value="$plan->currency ?? 'CHF'" :options="['CHF' => 'CHF', 'EUR' => 'EUR', 'USD' => 'USD', 'GBP' => 'GBP']" />
        @foreach(['price_monthly' => 'Preis pro Monat', 'price_yearly' => 'Preis pro Jahr', 'price_once' => 'Einmalpreis'] as $key => $label)
            <x-field :name="$key" type="number" step="0.01" min="0" :label="__($label)" :value="($plan->$key ?? 0) / 100" />
        @endforeach
        @foreach(config('platform.limits') as $key => $label)<x-field :name="'limits['.$key.']'" type="number" min="0" :label="__($label).' ('.__('leer = unbegrenzt').')'" :value="$plan->limits[$key] ?? null" />@endforeach
    </div>
    @foreach(config('platform.features') as $key => $label)<x-field :name="'features['.$key.']'" type="checkbox" :label="__($label)" :value="$plan->limits[$key] ?? false" />@endforeach
    <x-field name="is_default" type="checkbox" :label="__('Standardtarif (kostenlos)')" :value="$plan->is_default" />
    <x-field name="active" type="checkbox" :label="__('Aktiv')" :value="$plan->exists ? $plan->active : true" />
    <button class="btn btn-primary">{{ __('Speichern') }}</button>
</form>
