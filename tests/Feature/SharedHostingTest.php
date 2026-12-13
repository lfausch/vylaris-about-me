<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SharedHostingTest extends TestCase
{
    public function test_cron_url_needs_the_token_and_runs_due_tasks_once(): void
    {
        $this->user();
        $this->get('/cron/'.str_repeat('a', 40))->assertNotFound();
        $this->travelTo(now()->setTime(4, 0));
        $this->get('/cron/'.DashboardController::cronToken())->assertOk()->assertSeeText('ok');
        $first = Setting::where('key', 'cron.daily')->value('value');
        $this->assertNotNull($first);

        $this->travel(10)->minutes();
        $this->artisan('platform cron')->assertSuccessful();
        $this->assertSame($first, Setting::where('key', 'cron.daily')->value('value'));

        $this->travel(1)->days();
        $this->artisan('platform cron')->assertSuccessful();
        $this->assertNotSame($first, Setting::where('key', 'cron.daily')->value('value'));
    }

    public function test_status_works_after_cron_with_a_persistent_cache(): void
    {
        // Production stores the cache in files, which does not restore objects.
        config(['cache.default' => 'file']);
        Cache::flush();
        $admin = $this->user();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->artisan('platform cron')->assertSuccessful();

        $this->getJson('/status')->assertOk()->assertJsonPath('services.Hintergrundprozesse', true);
        $this->actingAs($admin)->get('/admin')->assertOk();
        Cache::flush();
    }

    public function test_branding_files_are_served_without_a_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('brand/0/logo.png', 'x');
        Storage::disk('public')->put('other.txt', 'x');

        $this->get('/storage/brand/0/logo.png')->assertOk();
        $this->get('/storage/other.txt')->assertNotFound();
        $this->get('/storage/brand/../other.txt')->assertNotFound();
    }
}
