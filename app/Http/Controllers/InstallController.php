<?php

namespace App\Http\Controllers;

use App\Services\Accounts;
use App\Services\Installer;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class InstallController extends Controller
{
    public function show(Installer $installer)
    {
        abort_if(is_file(config('platform.installed_marker')), 404);

        return view('install', ['checks' => $installer->requirements(), 'preset' => $installer->databasePreset()]);
    }

    public function store(Request $request, Installer $installer, Accounts $accounts, Settings $settings)
    {
        abort_if(is_file(config('platform.installed_marker')), 404);
        $data = $request->validate([
            'setup_token' => ['nullable', 'string'],
            'app_url' => ['required', 'url'],
            'db_connection' => ['required', 'in:mysql,mariadb,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'nullable', 'string'],
            'db_port' => ['nullable', 'integer'],
            'db_database' => ['required_unless:db_connection,sqlite', 'nullable', 'string'],
            'db_username' => ['required_unless:db_connection,sqlite', 'nullable', 'string'],
            'db_password' => ['nullable', 'string'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'brand_name' => ['required', 'string', 'max:60'],
            'brand_primary' => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
        ]);
        // Without a token anyone reaching a fresh server could claim it.
        if (($token = config('platform.setup_token')) && ! hash_equals($token, (string) ($data['setup_token'] ?? ''))) {
            throw ValidationException::withMessages(['setup_token' => __('Das Setup-Token ist falsch.')]);
        }
        if (array_filter($installer->requirements(), fn ($c) => ! $c['ok'])) {
            throw ValidationException::withMessages(['app_url' => __('Die Systemanforderungen sind nicht erfüllt.')]);
        }

        // Finish even if the browser or a proxy gives up, and never run twice at once:
        // a second click waits here until the first one is through.
        ignore_user_abort(true);
        @set_time_limit(0);
        $lock = fopen(storage_path('app/.install.lock'), 'c');
        flock($lock, LOCK_EX);
        clearstatcache();
        if (is_file(config('platform.installed_marker'))) {
            return redirect('/login')->with('status', __('Installation abgeschlossen.'));
        }

        try {
            $installer->database($data);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['db_host' => __('Datenbank konnte nicht eingerichtet werden: :error', ['error' => $e->getMessage()])]);
        }

        $user = $accounts->register(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()]);
        $user->forceFill(['is_super_admin' => true, 'email_verified_at' => now()])->save();
        $settings->set('brand.name', $data['brand_name']);
        $settings->set('brand.primary', $data['brand_primary']);
        $installer->finish();
        Auth::login($user);

        return redirect('/dashboard')->with('status', __('Installation abgeschlossen.'));
    }
}
