<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Workspace;
use App\Services\Accounts;
use App\Services\Companies;
use App\Services\Onboarding;
use App\Services\Slugs;
use App\Services\Settings;
use App\Services\Totp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function __construct(private Accounts $accounts, private Settings $settings) {}

    private function registrationOpen(): bool
    {
        return $this->settings->get('registration', '1') === '1';
    }

    public function showLogin(?Organization $company = null)
    {
        $panel = Workspace::panel(request());
        $company ??= $panel;

        // Providers only know the address of the platform, so a company domain offers the password alone.
        return view('auth.login', [
            'company' => $company,
            'registration' => ! $company && $this->registrationOpen(),
            'social' => $panel ? [] : array_filter(['github', 'google'], fn ($p) => config("services.$p.client_id")),
            'sso' => ! $panel && config('platform.sso.issuer') ? config('platform.sso.label') : null,
            'passkeys' => ! $panel,
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            event(new \Illuminate\Auth\Events\Failed('web', $user, $credentials));
            throw ValidationException::withMessages(['email' => __('Die Zugangsdaten sind falsch.')]);
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    /** Every login path ends here, so the second factor cannot be skipped. */
    private function signIn(Request $request, User $user, bool $remember = false)
    {
        if ($user->suspended_at) {
            throw ValidationException::withMessages(['email' => __('Dieses Konto ist gesperrt.')]);
        }
        if ($user->totp_secret) {
            $request->session()->put('2fa', ['user' => $user->id, 'remember' => $remember, 'at' => time()]);

            return redirect()->route('two-factor');
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function showTwoFactor(Request $request)
    {
        return $request->session()->has('2fa') ? view('auth.two-factor') : redirect()->route('login');
    }

    public function twoFactor(Request $request, Totp $totp)
    {
        $pending = $request->session()->get('2fa');
        if (! $pending || time() - $pending['at'] > 600) {
            return redirect()->route('login');
        }
        $user = User::findOrFail($pending['user']);
        if (! $totp->verify($user, (string) $request->validate(['code' => 'required|string'])['code'])) {
            $this->audit('2fa.failed', ['user' => $user->id], 'security');
            throw ValidationException::withMessages(['code' => __('Der Code ist ungültig.')]);
        }
        $request->session()->forget('2fa');
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function showRegister()
    {
        abort_unless($this->registrationOpen(), 404);

        return view('auth.register', ['type' => in_array(request('type'), Organization::TYPES, true) ? request('type') : 'personal']);
    }

    public function register(Request $request, Companies $companies, Slugs $slugs)
    {
        abort_unless($this->registrationOpen(), 404);
        // Honeypot: people never see this field.
        abort_if($request->filled('website'), 422);
        $type = $request->input('type', 'personal');
        abort_unless(in_array($type, Organization::TYPES, true), 422);
        $company = $type !== 'personal';
        $data = $request->validate(($company ? [
            'company_name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:#://|www\.#i'],
            'company_slug' => $slugs->companyRules(),
        ] : []) + [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'consent' => 'accepted',
        ]);
        $legal = app(\App\Services\Legal::class);
        // A reseller's panel domain assigns new customers to that reseller.
        $reseller = Organization::where('is_reseller', true)
            ->whereIn('id', \App\Models\Setting::where('key', 'panel_domain')->where('value', $request->getHost())->pluck('organization_id'))
            ->value('id');
        $user = DB::transaction(function () use ($data, $reseller, $company, $companies, $type, $legal) {
            // The company claims its address first, so the private account cannot take it.
            $user = $this->accounts->register(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()], $reseller);
            if ($company) {
                // The single consent box of a company registration covers the agreement.
                $legal->acceptDpa($companies->create($user, $type, $data['company_name'], $data['company_slug']), $user);
            }

            return $user;
        });
        $legal->accept($user);
        $this->audit('consent.terms', ['user' => $user->id]);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return $company ? redirect('/company/setup') : redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        // Someone who worked for a company lands on its sign-in page again.
        $company = $this->org();
        $target = $company?->isCompany() && ! Workspace::panel($request) && ! $request->user()->is_super_admin ? "/{$company->slug}/login" : '/';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($target);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Broker::sendResetLink($request->only('email'));

        // Same answer whether the address exists or not.
        return $this->ok('Falls ein Konto existiert, wurde eine E-Mail versendet.');
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Password::defaults()]]);
        $status = Broker::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        });
        if ($status !== Broker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('Der Link ist ungültig oder abgelaufen.')]);
        }

        return redirect()->route('login')->with('status', __('Passwort geändert.'));
    }

    public function verify(EmailVerificationRequest $request)
    {
        if (! $request->user()->email_verified_at) {
            $request->user()->markEmailAsVerified();
            event(new Verified($request->user()));
        }
        app(Onboarding::class)->autoJoin($request->user()->refresh());

        $setup = app(Companies::class)->ownerVerified($request->user()->refresh());

        return redirect($setup ? '/company/setup' : '/dashboard')->with('status', __('E-Mail-Adresse bestätigt.'));
    }

    public function resend(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return $this->ok('Bestätigungs-E-Mail versendet.');
    }

    public function redirectSocial(Request $request, string $provider)
    {
        abort_unless(in_array($provider, ['github', 'google', 'sso'], true), 404);
        if ($provider !== 'sso') {
            abort_unless(config("services.$provider.client_id"), 404);

            return Socialite::driver($provider)->redirect();
        }
        $meta = $this->discovery();
        $request->session()->put('oidc_state', $state = Str::random(40));
        $request->session()->put('oidc_nonce', $nonce = Str::random(40));

        return redirect($meta['authorization_endpoint'].'?'.http_build_query([
            'response_type' => 'code', 'client_id' => config('platform.sso.client_id'), 'scope' => 'openid email profile',
            'redirect_uri' => route('social.callback', 'sso'), 'state' => $state, 'nonce' => $nonce,
        ]));
    }

    private function discovery(): array
    {
        abort_unless($issuer = config('platform.sso.issuer'), 404);

        return Http::timeout(8)->get(rtrim($issuer, '/').'/.well-known/openid-configuration')->throw()->json();
    }

    /** @return array{id:string,email:string,name:string,verified:bool} */
    private function externalIdentity(Request $request, string $provider): array
    {
        if ($provider !== 'sso') {
            abort_unless(config("services.$provider.client_id"), 404);
            $remote = Socialite::driver($provider)->user();
            // GitHub only returns verified primary addresses; Google flags them.
            $verified = $provider === 'github' || ($remote->user['email_verified'] ?? false);

            return ['id' => (string) $remote->getId(), 'email' => (string) $remote->getEmail(), 'name' => $remote->getName() ?: $remote->getNickname(), 'verified' => (bool) $verified];
        }
        abort_unless($request->query('state') && hash_equals((string) $request->session()->pull('oidc_state'), (string) $request->query('state')), 403);
        $meta = $this->discovery();
        $token = Http::asForm()->timeout(8)->post($meta['token_endpoint'], [
            'grant_type' => 'authorization_code', 'code' => $request->query('code'), 'redirect_uri' => route('social.callback', 'sso'),
            'client_id' => config('platform.sso.client_id'), 'client_secret' => config('platform.sso.client_secret'),
        ])->throw()->json();
        // Claims come from the userinfo endpoint over TLS with the fresh access token.
        $info = Http::withToken($token['access_token'])->timeout(8)->get($meta['userinfo_endpoint'])->throw()->json();

        $email = (string) ($info['email'] ?? '');
        $verified = (bool) ($info['email_verified'] ?? false);
        // Some directories (Entra ID) never state it; the operator may vouch for their own.
        if (! $verified && config('platform.sso.trust_email')) {
            $email = $email ?: (filter_var($info['preferred_username'] ?? '', FILTER_VALIDATE_EMAIL) ?: '');
            // That trust never reaches a platform administrator.
            $verified = $email !== '' && ! User::where('email', $email)->where('is_super_admin', true)->exists();
        }

        return ['id' => (string) $info['sub'], 'email' => $email, 'name' => (string) ($info['name'] ?? $email), 'verified' => $verified];
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, ['github', 'google', 'sso'], true), 404);
        $identity = $this->externalIdentity($request, $provider);
        $link = SocialAccount::where(['provider' => $provider, 'provider_id' => $identity['id']])->first();

        if (! $link) {
            if (! $identity['email'] || ! $identity['verified']) {
                return redirect()->route('login')->withErrors(['email' => __('Der Anbieter hat keine bestätigte E-Mail-Adresse geliefert.')]);
            }
            $user = User::where('email', $identity['email'])->first();
            // Never attach to a local account whose address was not proven.
            if ($user && ! $user->email_verified_at) {
                return redirect()->route('login')->withErrors(['email' => __('Bitte melde dich mit Passwort an und bestätige zuerst deine E-Mail-Adresse.')]);
            }
            if (! $user) {
                abort_unless($this->registrationOpen() || $provider === 'sso', 403);
                $user = $this->accounts->register(['name' => $identity['name'], 'email' => $identity['email'], 'password' => Str::random(40), 'locale' => app()->getLocale()]);
                $user->forceFill(['email_verified_at' => now()])->save();
                app(Onboarding::class)->autoJoin($user);
            }
            $link = SocialAccount::create(['user_id' => $user->id, 'provider' => $provider, 'provider_id' => $identity['id']]);
        }

        return $this->signIn($request, $link->user);
    }
}
