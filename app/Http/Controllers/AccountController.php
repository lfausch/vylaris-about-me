<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function show(Request $request, Totp $totp)
    {
        $user = $request->user();
        $pending = $request->session()->get('totp_setup');

        return view('account', [
            'user' => $user,
            'qr' => $pending ? $totp->qr($pending, $user->email, config('platform.branding.name')) : null,
            'pending' => $pending,
            'passkeys' => $user->webAuthnCredentials()->get(),
            'sessions' => config('session.driver') === 'database' ? DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get() : collect(),
        ]);
    }

    private function confirmPassword(Request $request): void
    {
        if (! Hash::check((string) $request->input('current_password'), $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('Das aktuelle Passwort ist falsch.')]);
        }
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:users,email,'.$user->id,
            'locale' => 'required|in:'.implode(',', array_keys(config('platform.locales'))),
            'timezone' => 'required|timezone:all',
        ]);
        if ($data['email'] !== $user->email) {
            $this->confirmPassword($request);
            $user->forceFill(['email_verified_at' => null]);
        }
        $user->fill($data)->save();
        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return $this->ok('Gespeichert.');
    }

    public function password(Request $request)
    {
        $this->confirmPassword($request);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);
        $request->user()->update($data);
        $this->endOtherSessions($request);
        $this->audit('password.changed', [], 'security');

        return $this->ok('Passwort geändert. Andere Sitzungen wurden beendet.');
    }

    public function logoutOthers(Request $request)
    {
        $this->confirmPassword($request);
        $this->endOtherSessions($request);

        return $this->ok('Andere Sitzungen wurden beendet.');
    }

    private function endOtherSessions(Request $request): void
    {
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->user()->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
    }

    public function totpStart(Request $request, Totp $totp)
    {
        $request->session()->put('totp_setup', $totp->secret());

        return redirect()->route('account')->withFragment('mfa');
    }

    public function totpConfirm(Request $request, Totp $totp)
    {
        $secret = $request->session()->get('totp_setup');
        if (! $secret || ! $totp->check($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('Der Code ist ungültig.')]);
        }
        $codes = $totp->recoveryCodes();
        $request->user()->forceFill(['totp_secret' => $secret, 'recovery_codes' => $codes['hashed']])->save();
        $request->session()->forget('totp_setup');
        $this->audit('2fa.enabled', [], 'security');

        return redirect()->route('account')->with('recovery', $codes['plain']);
    }

    public function totpDisable(Request $request)
    {
        $this->confirmPassword($request);
        $request->user()->forceFill(['totp_secret' => null, 'recovery_codes' => null])->save();
        $this->audit('2fa.disabled', [], 'security');

        return $this->ok('Zwei-Faktor-Anmeldung deaktiviert.');
    }

    public function deletePasskey(Request $request, string $id)
    {
        $request->user()->webAuthnCredentials()->whereKey($id)->delete();

        return $this->ok('Passkey entfernt.');
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $organizations = $user->memberships()->with('organization', 'role')->get();
        $personal = $organizations->filter(fn ($m) => $m->organization->is_personal && $m->role->key === 'owner')->pluck('organization_id');
        $data = [
            'account' => $user->only('name', 'email', 'locale', 'timezone', 'created_at'),
            'employee_pages' => \App\Models\Employee::with('organization:id,name', 'profile.components')->where('user_id', $user->id)->get(),
            'memberships' => $organizations->map(fn ($m) => ['organization' => $m->organization->name, 'role' => $m->role->name]),
            'profiles' => \App\Models\Profile::withoutGlobalScope('tenant')->with('components')->whereIn('organization_id', $personal)->get(),
            'pages' => \App\Models\Page::withoutGlobalScope('tenant')->whereIn('organization_id', $personal)->get(),
            'media' => \App\Models\Media::withoutGlobalScope('tenant')->whereIn('organization_id', $personal)->get(['name', 'mime', 'size', 'created_at']),
            'submissions' => \App\Models\Submission::withoutGlobalScope('tenant')->whereIn('organization_id', $personal)->get(),
            'notices' => Notice::where('user_id', $user->id)->get(['title', 'body', 'created_at']),
        ];
        $this->audit('privacy.export');

        return response()->streamDownload(fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'export.json', ['Content-Type' => 'application/json']);
    }

    public function destroy(Request $request)
    {
        $this->confirmPassword($request);
        $user = $request->user();
        if ($user->is_super_admin && \App\Models\User::where('is_super_admin', true)->count() === 1) {
            throw ValidationException::withMessages(['current_password' => __('Der letzte Super-Admin kann nicht gelöscht werden.')]);
        }
        foreach ($user->memberships()->with('organization', 'role')->get() as $membership) {
            $organization = $membership->organization;
            // A company with staff must not be left without an owner.
            if ($organization->isCompany() && $membership->role->key === 'owner'
                && $organization->memberships()->where('user_id', '!=', $user->id)->exists()
                && ! $organization->memberships()->where('user_id', '!=', $user->id)->where('role_id', $membership->role_id)->exists()) {
                throw ValidationException::withMessages(['current_password' => __('Du bist einziger Inhaber von :org. Übertrage zuerst die Inhaberrolle oder lösche die Organisation.', ['org' => $organization->name])]);
            }
        }
        $this->audit('privacy.account_deleted', ['user' => $user->id]);
        DB::transaction(function () use ($user) {
            foreach (\App\Models\Employee::where('user_id', $user->id)->get() as $employee) {
                app(\App\Services\Onboarding::class)->offboard($employee);
            }
            foreach ($user->memberships()->with('organization')->get() as $membership) {
                $organization = $membership->organization;
                $others = $organization->memberships()->where('user_id', '!=', $user->id)->exists();
                if (! $others && ! $organization->children()->exists()) {
                    \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory("media/{$organization->id}");
                    $organization->delete();
                }
            }
            $user->tokens()->delete();
            $user->webAuthnCredentials()->delete();
            $user->delete();
        });
        Auth::guard('web')->logout();
        $request->session()->invalidate();

        return redirect('/');
    }

    public function notices(Request $request)
    {
        return view('notices', ['notices' => Notice::where('user_id', $request->user()->id)->latest('id')->paginate(30)]);
    }

    public function readNotices(Request $request)
    {
        Notice::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $this->ok('Alle als gelesen markiert.');
    }

    /** Polled by the page to raise browser notifications and the unread badge. */
    public function unread(Request $request)
    {
        $query = Notice::where('user_id', $request->user()->id)->whereNull('read_at');

        return response()->json(['count' => $query->count(), 'latest' => $query->latest('id')->first(['id', 'title', 'body'])]);
    }

    public function preferences(Request $request)
    {
        $prefs = [];
        foreach (array_keys(config('platform.events')) as $event) {
            $key = str_replace('.', '_', $event);
            $prefs[$event] = ['app' => $request->boolean("app_$key"), 'mail' => $request->boolean("mail_$key")];
        }
        $request->user()->update(['notification_prefs' => $prefs]);

        return $this->ok('Gespeichert.');
    }
}
