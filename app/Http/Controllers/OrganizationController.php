<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Services\Access;
use App\Services\Accounts;
use App\Services\Domains;
use App\Services\Events;
use App\Services\Onboarding;
use App\Services\Settings;
use App\Support\Tenant;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class OrganizationController extends Controller
{
    public function __construct(private Access $access, private Accounts $accounts, private Settings $settings) {}

    public function switch(Request $request, int $id)
    {
        abort_unless($this->access->organizations($request->user())->contains('id', $id), 403);
        $request->user()->forceFill(['current_organization_id' => $id])->save();

        return redirect(match ($request->input('to')) { 'company' => '/company', 'profiles' => '/profiles', default => '/dashboard' });
    }

    public function show()
    {
        $organization = $this->org();
        foreach (array_keys(config('platform.system_roles')) as $key) {
            $this->accounts->systemRole($key);
        }

        return view('organization', [
            'current' => $organization,
            'advanced' => $this->limits()->has($organization, 'organizations'),
            'members' => Membership::with('user', 'role')->where('organization_id', $organization->id)->get(),
            'roles' => $this->roles(),
            'invitations' => Invitation::with('role')->where('organization_id', $organization->id)->latest('id')->limit(30)->get(),
            'children' => $organization->children()->get(),
            'tracking' => collect(['ga4', 'gtm', 'matomo_url', 'matomo_site'])->mapWithKeys(fn ($k) => [$k => $this->settings->get("tracking.$k", '', $organization->id)]),
        ]);
    }

    private function roles()
    {
        return Role::whereNull('organization_id')->orWhereIn('organization_id', $this->org()->lineage())->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'not_regex:#://|www\\.#i'], 'sub' => 'nullable|boolean', 'type' => 'nullable|in:company,club']);
        $attributes = ['reseller_id' => $this->org()->reseller_id, 'type' => $data['type'] ?? 'company'];
        if ($request->user()->is_super_admin || $this->settings->get('company_approval', 'verify') === 'open') {
            $attributes['approved_at'] = now();
        }
        if ($request->boolean('sub')) {
            abort_unless($this->access->allows($request->user(), $this->org(), 'settings.manage') && ! $this->org()->is_personal, 403);
            $this->limits()->ensureFeature($this->org(), 'organizations');
            $attributes['parent_id'] = $this->org()->id;
        }
        $organization = $this->accounts->createOrganization($request->user(), $data['name'], $attributes);
        $request->user()->forceFill(['current_organization_id' => $organization->id])->save();
        $this->audit('organization.created', ['id' => $organization->id]);

        return redirect()->route('organization')->with('status', __('Organisation erstellt.'));
    }

    public function update(Request $request)
    {
        $organization = $this->org();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'retention_days' => 'required|integer|min:7|max:1095',
            'email_domain' => ['nullable', 'regex:/^([a-z0-9-]+\.)+[a-z]{2,}$/i', Rule::notIn(Domains::FREE_MAIL)],
            'domain_auto_join' => 'nullable|boolean',
            'tracking.ga4' => ['nullable', 'regex:/^G-[A-Z0-9]+$/'],
            'tracking.gtm' => ['nullable', 'regex:/^GTM-[A-Z0-9]+$/'],
            'tracking.matomo_url' => 'nullable|url:https',
            'tracking.matomo_site' => 'nullable|integer|min:1',
        ]);
        $organization->fill(['name' => $data['name'], 'retention_days' => $data['retention_days']]);
        // Companies set their domain in the company administration, so the form may leave it out.
        if ($request->has('email_domain')) {
            app(Domains::class)->setOrganizationDomain($organization, $data['email_domain'] ?? null);
            $organization->domain_auto_join = $request->boolean('domain_auto_join');
        }
        $organization->save();
        foreach (['ga4', 'gtm', 'matomo_url', 'matomo_site'] as $key) {
            $this->settings->set("tracking.$key", $data['tracking'][$key] ?? null, $organization->id);
        }
        $this->audit('organization.updated');

        return $this->ok('Gespeichert.');
    }

    public function verifyDomain(Domains $domains)
    {
        return $domains->verifyOrganization($this->org())
            ? $this->ok('Unternehmensdomain verifiziert.')
            : back()->withErrors(['email_domain' => __('TXT-Eintrag noch nicht gefunden. DNS-Änderungen können dauern.')]);
    }

    private function assignableRole(Request $request, int $roleId): Role
    {
        $role = $this->roles()->firstWhere('id', $roleId) ?? abort(422);
        abort_unless($this->access->canGrant($request->user(), $this->org(), $role->permissions), 403, __('Du kannst keine höheren Rechte vergeben als deine eigenen.'));

        return $role;
    }

    public function invite(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'role_id' => 'required|integer']);
        $role = $this->assignableRole($request, (int) $data['role_id']);
        $this->limits()->ensureRoom($this->org(), 'members');
        $token = Str::random(48);
        Invitation::where(['organization_id' => $this->org()->id, 'email' => $data['email']])->whereNull('accepted_at')->update(['revoked_at' => now()]);
        $invitation = Invitation::create([
            'organization_id' => $this->org()->id, 'role_id' => $role->id, 'email' => strtolower($data['email']),
            'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7), 'invited_by' => $request->user()->id,
        ]);
        $link = route('invite.show', $token);
        $sent = rescue(fn () => Mail::raw(__('Du wurdest zu :org eingeladen. Link (7 Tage gültig): :link', ['org' => $this->org()->name, 'link' => $link]),
            fn ($m) => $m->to($data['email'])->subject(__('Einladung zu :org', ['org' => $this->org()->name]))) !== null, false);
        $this->audit('invitation.created', ['email' => $data['email']]);
        // A link the administrator never saw proves control over the address when it is used.
        if ($sent && ! in_array(config('mail.default'), ['log', 'array'], true)) {
            $invitation->update(['proves_email' => true]);

            return $this->ok('Einladung versendet.');
        }

        return back()->with('status', __('Einladung erstellt, die E-Mail konnte nicht gesendet werden.'))->with('invite_link', $link);
    }

    public function revoke(Invitation $invitation)
    {
        abort_unless($invitation->organization_id === $this->org()->id, 404);
        $invitation->update(['revoked_at' => now()]);

        return $this->ok('Einladung widerrufen.');
    }

    private function findInvitation(string $token): Invitation
    {
        $invitation = Invitation::where('token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless($invitation->isPending(), 410, __('Diese Einladung ist nicht mehr gültig.'));

        return $invitation;
    }

    public function showInvitation(string $token)
    {
        $invitation = $this->findInvitation($token);
        if (! auth()->check()) {
            session(['url.intended' => route('invite.show', $token)]);
        }

        return view('auth.invite', [
            'invitation' => $invitation, 'token' => $token,
            'exists' => User::where('email', $invitation->email)->exists(),
            'employee' => $this->employeeFor($invitation),
        ]);
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->findInvitation($token);
        abort_unless(strcasecmp($request->user()->email, $invitation->email) === 0, 403, __('Diese Einladung gilt für eine andere E-Mail-Adresse.'));

        return $this->join($invitation, $request->user());
    }

    /** New people create their account right on the invitation page. */
    public function registerInvited(Request $request, string $token)
    {
        $invitation = $this->findInvitation($token);
        abort_if(User::where('email', $invitation->email)->exists(), 422, __('Für diese Adresse gibt es bereits ein Konto. Bitte melde dich an.'));
        $data = $request->validate(['name' => 'required|string|max:100', 'password' => ['required', 'confirmed', Password::defaults()], 'consent' => 'accepted']);
        $user = $this->accounts->register(['name' => $data['name'], 'email' => $invitation->email, 'password' => $data['password'], 'locale' => app()->getLocale()]);
        if ($invitation->proves_email) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        app(\App\Services\Legal::class)->accept($user);
        $this->audit('consent.terms', ['user' => $user->id]);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return $this->join($invitation, $user->refresh());
    }

    private function employeeFor(Invitation $invitation): ?Employee
    {
        return Employee::where(['organization_id' => $invitation->organization_id, 'email' => $invitation->email, 'status' => 'invited'])->first();
    }

    private function join(Invitation $invitation, User $user)
    {
        $employee = $this->employeeFor($invitation);
        DB::transaction(function () use ($invitation, $user) {
            Membership::firstOrCreate(['organization_id' => $invitation->organization_id, 'user_id' => $user->id], ['role_id' => $invitation->role_id]);
            $invitation->update(['accepted_at' => now()]);
            // Only a link that travelled by e-mail proves control over the address.
            $user->forceFill(['email_verified_at' => $invitation->proves_email ? ($user->email_verified_at ?? now()) : $user->email_verified_at,
                'current_organization_id' => $invitation->organization_id])->save();
        });
        if ($employee) {
            app(Onboarding::class)->activate($employee, $user);
        }
        Tenant::run($invitation->organization, fn () => app(Events::class)->emit($invitation->organization, 'member.joined', ['name' => $user->name]));

        return redirect($employee ? '/my-page' : '/dashboard')->with('status', __('Willkommen im Team.'));
    }

    private function member(Membership $membership): Membership
    {
        abort_unless($membership->organization_id === $this->org()->id, 404);

        return $membership;
    }

    private function keepOwner(Membership $membership): void
    {
        $owner = $this->accounts->systemRole('owner')->id;
        abort_if($membership->role_id === $owner && Membership::where(['organization_id' => $membership->organization_id, 'role_id' => $owner])->count() === 1,
            422, __('Die letzte Inhaberrolle kann nicht entfernt werden.'));
    }

    public function updateMember(Request $request, Membership $membership)
    {
        $this->member($membership);
        $role = $this->assignableRole($request, (int) $request->validate(['role_id' => 'required|integer'])['role_id']);
        abort_unless($this->access->canGrant($request->user(), $this->org(), $membership->role->permissions), 403);
        if ($role->id !== $membership->role_id) {
            $this->keepOwner($membership);
            $membership->update(['role_id' => $role->id]);
            $this->audit('member.role', ['user' => $membership->user_id, 'role' => $role->name]);
        }

        return $this->ok('Gespeichert.');
    }

    public function removeMember(Request $request, Membership $membership)
    {
        $this->member($membership);
        abort_unless($this->access->canGrant($request->user(), $this->org(), $membership->role->permissions), 403);
        $this->keepOwner($membership);
        $membership->delete();
        $this->audit('member.removed', ['user' => $membership->user_id]);

        return $this->ok('Mitglied entfernt.');
    }

    public function storeRole(Request $request)
    {
        $this->limits()->ensureFeature($this->org(), 'organizations');
        $data = $request->validate(['name' => 'required|string|max:60', 'permissions' => 'required|array|min:1', 'permissions.*' => [Rule::in(array_keys(config('platform.permissions')))]]);
        abort_unless($this->access->canGrant($request->user(), $this->org(), $data['permissions']), 403);
        Role::create($data + ['organization_id' => $this->org()->id]);

        return $this->ok('Rolle erstellt.');
    }

    public function deleteRole(Role $role)
    {
        abort_unless($role->organization_id === $this->org()->id, 404);
        if (Membership::where('role_id', $role->id)->exists()) {
            return back()->withErrors(['role' => __('Die Rolle ist noch Mitgliedern zugewiesen.')]);
        }
        $role->delete();

        return $this->ok('Gelöscht.');
    }

    public function destroy(Request $request)
    {
        $organization = $this->org();
        abort_if($organization->is_personal, 422);
        abort_if($organization->children()->exists() || Organization::where('reseller_id', $organization->id)->exists(), 422, __('Zuerst Unterorganisationen und Kunden entfernen.'));
        abort_unless($request->input('confirm') === $organization->name, 422, __('Der Name stimmt nicht überein.'));
        $this->audit('organization.deleted', ['id' => $organization->id]);
        \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory("media/{$organization->id}");
        $organization->delete();

        return redirect('/dashboard')->with('status', __('Organisation gelöscht.'));
    }
}
