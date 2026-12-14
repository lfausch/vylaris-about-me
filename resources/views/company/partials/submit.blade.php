@if($wizard)
    <input type="hidden" name="wizard" value="1">
    <div class="flex flex-wrap items-center gap-3"><button class="btn btn-primary">{{ __('Speichern und weiter') }} <i class="bx bx-right-arrow-alt"></i></button>
        <a class="text-sm text-muted" href="/company/setup?step={{ \App\Http\Controllers\CompanyController::STEPS[array_search($section, \App\Http\Controllers\CompanyController::STEPS, true) + 1] }}">{{ __('Überspringen') }}</a></div>
@else
    <button class="btn btn-primary">{{ __('Speichern') }}</button>
@endif
