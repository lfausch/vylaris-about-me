<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\Access;
use App\Services\Navigation;
use App\Services\Workspace;
use Illuminate\Http\Request;

/** The sign-in page of a company at /{company}/login. */
class CompanyLoginController extends Controller
{
    public function __construct(private Access $access) {}

    private function find(string $slug): Organization
    {
        return Organization::where('slug', $slug)->whereIn('type', ['company', 'club'])->whereNull('suspended_at')->firstOrFail();
    }

    public function show(Request $request, AuthController $auth, string $company)
    {
        $organization = $this->find($company);
        if (auth()->check()) {
            return redirect("/{$organization->slug}/start");
        }
        // Password, passkey and single sign-on all continue there.
        $request->session()->put('url.intended', url("{$organization->slug}/start"));

        return $auth->showLogin($organization);
    }

    /** Leads each person to what they may do in this company. */
    public function start(Request $request, Navigation $menu, string $company)
    {
        $organization = $this->find($company);
        $user = $request->user();
        if (! $this->access->organizations($user)->contains('id', $organization->id)) {
            return redirect('/dashboard')->with('status', __('Dein Konto gehört nicht zu :org.', ['org' => $organization->name]));
        }
        $user->forceFill(['current_organization_id' => $organization->id])->save();

        return redirect($menu->manages($user, $organization) ? Workspace::base($organization, $request) : '/my-page');
    }
}
