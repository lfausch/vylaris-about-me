<?php

namespace Tests;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\User;
use App\Services\Accounts;
use App\Services\Profiles;
use App\Services\SafeHttp;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Tenant::set(null);
        config(['platform.installed_marker' => __FILE__, 'platform.mode' => 'saas']);
        $this->withoutVite();
        Storage::fake('local');
        // Deterministic DNS for the SSRF guard.
        $this->app->bind(SafeHttp::class, fn () => new class extends SafeHttp
        {
            protected function resolve(string $host): array
            {
                return $host === 'internal.example' ? ['10.0.0.5'] : ['93.184.216.34'];
            }
        });
    }

    protected function user(string $email = 'a@example.com', ?string $plan = null): User
    {
        $user = app(Accounts::class)->register(['name' => strtok($email, '@'), 'email' => $email, 'password' => 'secret-password-1']);
        $user->forceFill(['email_verified_at' => now()])->save();
        if ($plan) {
            $this->org($user)->forceFill(['plan_id' => Plan::where('slug', $plan)->value('id')])->save();
        }

        return $user;
    }

    protected function org(User $user): Organization
    {
        return Organization::find($user->fresh()->current_organization_id);
    }

    protected function profile(User $user, string $slug = 'demo', array $components = [], bool $publish = true): Profile
    {
        return Tenant::run($this->org($user), function () use ($user, $slug, $components, $publish) {
            $profile = Profile::create(['slug' => $slug, 'title' => ucfirst($slug)]);
            app(Profiles::class)->saveDraft($profile, $components ?: [['type' => 'header', 'config' => ['name' => 'Name']]], []);
            if ($publish) {
                app(Profiles::class)->publish($profile, $user->id);
            }

            return $profile->refresh();
        });
    }

    protected function guest(): static
    {
        // A login made by a request lives in the session.
        session()->flush();
        auth()->forgetGuards();
        Tenant::set(null);

        return $this;
    }
}
