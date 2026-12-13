<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Report;
use App\Services\Backups;
use App\Services\Moderation;
use App\Services\PluginRegistry;
use App\Services\Updater;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class OperationsTest extends TestCase
{
    public function test_backup_restores_data_and_detects_tampering(): void
    {
        $this->profile($this->user());
        $backups = app(Backups::class);
        $backup = $backups->create();
        $this->assertSame('complete', $backup->status, (string) $backup->error);

        Profile::query()->delete();
        $backups->restore($backup);
        $this->assertSame(1, Profile::count());

        file_put_contents($backups->path($backup), 'x', FILE_APPEND);
        $this->assertFalse($backups->verify($backup));
        @unlink($backups->path($backup));
    }

    public function test_moderation_can_be_reverted(): void
    {
        $user = $this->user();
        $admin = $this->user('admin@example.com');
        $profile = $this->profile($user);
        $report = Report::create(['profile_id' => $profile->id, 'reason' => 'spam']);

        $action = app(Moderation::class)->act('suspend_profile', $admin, $profile, $report, 'Spam');
        $this->guest()->get('/demo')->assertStatus(410);
        app(Moderation::class)->revert($action);
        $this->get('/demo')->assertOk();
    }

    private function package(string $privateKey, array $files, string $version = '9.0.0'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rel');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $hashes = [];
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
            $hashes[$name] = hash('sha256', $content);
        }
        $json = json_encode(['version' => $version, 'files' => $hashes]);
        $zip->addFromString('release.json', $json);
        $zip->addFromString('release.sig', base64_encode(sodium_crypto_sign_detached($json, $privateKey)));
        $zip->close();

        return $path;
    }

    public function test_update_packages_need_a_valid_signature_and_safe_paths(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['platform.update_public_key' => base64_encode(sodium_crypto_sign_publickey($pair))]);
        $updater = app(Updater::class);
        $inspect = function (string $path) use ($updater) {
            $zip = new ZipArchive;
            $zip->open($path);

            return $updater->inspect($zip);
        };

        $this->assertSame('9.0.0', $inspect($this->package(sodium_crypto_sign_secretkey($pair), ['app/x.php' => 'x', '.env.example' => 'x', '.htaccess' => 'x']))['version']);
        foreach ([
            $this->package(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair()), ['app/x.php' => 'x']),
            $this->package(sodium_crypto_sign_secretkey($pair), ['.env' => 'x']),
            $this->package(sodium_crypto_sign_secretkey($pair), ['../x' => 'x']),
            $this->package(sodium_crypto_sign_secretkey($pair), ['app/x.php' => 'x'], '0.0.1'),
        ] as $bad) {
            try {
                $inspect($bad);
                $this->fail('accepted');
            } catch (\RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_plugin_manifests_cannot_ask_for_unknown_rights(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PluginRegistry::class)->manifest(json_encode(['slug' => 'abc', 'name' => 'A', 'version' => '1.0.0', 'permissions' => ['database']]));
    }
}
