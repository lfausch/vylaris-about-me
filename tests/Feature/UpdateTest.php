<?php

namespace Tests\Feature;

use App\Services\Releases;
use App\Services\Settings;
use App\Services\Updater;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class UpdateTest extends TestCase
{
    private function release(string $version, array $extra = []): array
    {
        return $extra + ['tag_name' => "v$version", 'draft' => false, 'prerelease' => false, 'body' => "Notes $version",
            'html_url' => "https://github.com/x/releases/$version",
            'assets' => [['name' => "vylaris-about-me-$version.zip", 'url' => "https://api.github.com/assets/$version"]]];
    }

    public function test_the_newest_fitting_github_release_is_offered(): void
    {
        config(['platform.version' => '1.2.0']);
        Http::fake(['api.github.com/*' => Http::response([
            $this->release('1.1.0'), $this->release('1.3.0'), $this->release('1.10.0'),
            $this->release('2.0.0', ['prerelease' => true]), $this->release('3.0.0', ['draft' => true]),
            $this->release('4.0.0', ['assets' => []]),
        ])]);
        $releases = app(Releases::class);

        $this->assertSame('1.10.0', $releases->check()['version']);
        app(Settings::class)->set('update.channel', 'beta');
        $this->assertSame('2.0.0', $releases->check()['version']);
        config(['platform.version' => '2.0.0']);
        $this->assertNull($releases->available());

        $admin = $this->user();
        $admin->forceFill(['is_super_admin' => true])->save();
        config(['platform.version' => '1.2.0']);
        $this->actingAs($admin)->get('/admin/updates')->assertOk()->assertSee('2.0.0');
    }

    public function test_beta_takes_pre_releases_in_addition_to_releases(): void
    {
        config(['platform.version' => '1.0.0']);
        Http::fake(['api.github.com/*' => Http::response([
            $this->release('1.3.0'), $this->release('1.2.0-beta.1', ['prerelease' => true]),
        ])]);
        $releases = app(Releases::class);

        $this->assertSame('1.3.0', $releases->check()['version']);
        foreach (['beta', 'staging'] as $channel) {
            app(Settings::class)->set('update.channel', $channel);
            $this->assertSame('beta', $releases->channel());
            // A newer release wins over an older pre-release.
            $this->assertSame('1.3.0', $releases->check()['version']);
        }

        $admin = $this->user();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin)->post('/admin/updates', ['action' => 'settings', 'channel' => 'staging'])->assertSessionHasErrors('channel');
        $this->post('/admin/updates', ['action' => 'settings', 'channel' => 'stable'])->assertSessionHasNoErrors();
        $this->assertNull($releases->available());
        $this->get('/admin/updates')->assertOk()->assertDontSee('value="staging"', false)->assertSee('1.3.0');
    }

    public function test_an_unreachable_github_is_reported_and_nothing_is_installed(): void
    {
        config(['platform.update_public_key' => base64_encode(random_bytes(32))]);
        Http::fake(['api.github.com/*' => Http::response('', 500)]);

        $this->assertNull(app(Releases::class)->auto());
        $this->assertNotNull(app(Settings::class)->get('update.error'));
    }

    public function test_the_download_asks_for_the_file_and_reports_a_broken_one(): void
    {
        $release = $this->release('9.0.0');
        Http::fake([
            'api.github.com/assets/*' => Http::response('{"name":"not a zip"}'),
            'api.github.com/*' => Http::response([$release]),
        ]);
        try {
            app(Releases::class)->install();
            $this->fail('A broken package must not install.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ZIP', $e->getMessage());
        }
        Http::assertSent(fn ($request) => str_contains($request->url(), '/assets/') && $request->header('Accept') === ['application/octet-stream']);
    }

    public function test_install_removes_files_the_new_release_no_longer_has(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['platform.update_public_key' => base64_encode(sodium_crypto_sign_publickey($pair)), 'platform.version' => '1.0.0']);
        $root = sys_get_temp_dir().'/vam-update-'.bin2hex(random_bytes(4));
        mkdir("$root/app", 0755, true);
        file_put_contents("$root/app/old.php", 'old');
        file_put_contents("$root/app/own.php", 'mine');
        file_put_contents("$root/.env", 'keep');
        file_put_contents("$root/release.json", json_encode(['files' => ['app/old.php' => '', '.env' => '']]));

        $zip = new ZipArchive;
        $zip->open($archive = "$root/new.zip", ZipArchive::CREATE);
        $json = json_encode(['version' => '1.1.0', 'files' => ['app/new.php' => hash('sha256', 'new')]]);
        $zip->addFromString('app/new.php', 'new');
        $zip->addFromString('release.json', $json);
        $zip->addFromString('release.sig', base64_encode(sodium_crypto_sign_detached($json, sodium_crypto_sign_secretkey($pair))));
        $zip->close();

        $record = app(Updater::class)->install($archive, 'stable', $root);
        $this->artisan('up');

        $this->assertSame('installed', $record->status, (string) $record->log);
        $this->assertFileExists("$root/app/new.php");
        $this->assertFileDoesNotExist("$root/app/old.php");
        $this->assertFileExists("$root/app/own.php");
        $this->assertFileExists("$root/.env");
        $this->assertSame($json, file_get_contents("$root/release.json"));
    }

    public function test_a_release_for_a_newer_docker_image_is_refused(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['platform.update_public_key' => base64_encode(sodium_crypto_sign_publickey($pair)), 'platform.runtime' => 2]);
        $zip = new ZipArchive;
        $zip->open($archive = sys_get_temp_dir().'/vam-rt-'.bin2hex(random_bytes(4)).'.zip', ZipArchive::CREATE);
        $json = json_encode(['version' => '99.0.0', 'requires' => ['runtime' => 3], 'files' => []]);
        $zip->addFromString('release.json', $json);
        $zip->addFromString('release.sig', base64_encode(sodium_crypto_sign_detached($json, sodium_crypto_sign_secretkey($pair))));
        $zip->close();

        $this->expectExceptionMessage('Docker');
        app(Updater::class)->install($archive);
    }

    public function test_changelog_is_split_into_versions_and_shown_on_the_page(): void
    {
        $entries = app(\App\Services\Changelog::class)->entries();
        $this->assertSame(trim(file_get_contents(base_path('VERSION'))), $entries[0]['version']);
        $this->assertNotEmpty($entries[0]['items']);
        $this->assertSame('1.10.2', \App\Services\Changelog::base('1.10.2-beta.3'));

        config(['platform.version' => $entries[0]['version']]);
        $admin = $this->user();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/updates')->assertOk()->assertSee('Installed')->assertSee($entries[0]['version']);
    }
}
