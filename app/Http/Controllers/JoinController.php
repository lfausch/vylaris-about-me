<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\Accounts;
use App\Services\Onboarding;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** The reusable link a company hands to its staff. */
class JoinController extends Controller
{
    private function company(string $code): Organization
    {
        return Organization::where('join_code', $code)->whereIn('type', ['company', 'club'])->whereNull('suspended_at')->firstOrFail();
    }

    public function show(string $code)
    {
        return view('auth.join', ['company' => $this->company($code), 'code' => $code]);
    }

    public function store(Request $request, Accounts $accounts, Onboarding $onboarding, string $code)
    {
        $company = $this->company($code);
        abort_if($request->filled('website'), 422);
        $user = $request->user();
        if (! $user) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:100', 'not_regex:#://|www\.#i'], 'email' => 'required|email|max:190|unique:users',
                'password' => ['required', 'confirmed', Password::defaults()], 'consent' => 'accepted',
            ]);
            $user = $accounts->register(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()]);
            app(\App\Services\Legal::class)->accept($user);
        $this->audit('consent.terms', ['user' => $user->id]);
            event(new Registered($user));
            Auth::login($user);
            $request->session()->regenerate();
        }
        $employee = $onboarding->join($company, $user->refresh());
        if ($employee->status === 'active') {
            $user->forceFill(['current_organization_id' => $company->id])->save();

            return redirect('/my-page')->with('status', __('Willkommen im Team.'));
        }

        return redirect('/dashboard')->with('status', __('Deine Anfrage an :org wurde gesendet.', ['org' => $company->name]));
    }
}
