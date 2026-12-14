<?php

namespace App\Services;

use App\Models\UpdateRecord;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Installs signed release archives: a zip with release.json (version, channel,
 * requires, files{path:sha256}), release.sig and the files. Code is snapshotted
 * before, and database plus code are rolled back if anything fails.
 */
class Updater
{
    private const PROTECTED = '#^(\.env$|storage/|\.git/|public/storage)#';

    public function __construct(private Backups $backups) {}

    /** Validates signature, versions and every file hash. Returns the manifest. */
    public function inspect(ZipArchive $zip, string $channel = 'stable'): array
    {
        $public = base64_decode((string) config('platform.update_public_key'), true);
        strlen((string) $public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || throw new RuntimeException(__('Kein Update-Schlüssel konfiguriert.'));
        $raw = $zip->getFromName('release.json');
        $sig = base64_decode((string) $zip->getFromName('release.sig'), true);
        if (! $raw || strlen((string) $sig) !== SODIUM_CRYPTO_SIGN_BYTES || ! sodium_crypto_sign_verify_detached($sig, $raw, $public)) {
            throw new RuntimeException(__('Die Signatur des Pakets ist ungültig.'));
        }
        $release = json_decode($raw, true);
        if (! version_compare($release['version'], config('platform.version'), '>')) {
            throw new RuntimeException(__('Das Paket ist nicht neuer als die installierte Version.'));
        }
        if (version_compare(PHP_VERSION, $release['requires']['php'] ?? '8.3', '<')) {
            throw new RuntimeException(__('Die PHP-Version ist zu alt für dieses Release.'));
        }
        if ($channel === 'stable' && ($release['channel'] ?? 'stable') !== 'stable') {
            throw new RuntimeException(__('Das Paket gehört nicht zum gewählten Update-Kanal.'));
        }
        if (config('platform.runtime') && ($release['requires']['runtime'] ?? 0) > config('platform.runtime')) {
            throw new RuntimeException(__('Diese Version braucht ein neues Docker-Image: die neue ZIP entpacken und sh install.sh ausführen.'));
        }
        foreach ($release['files'] as $file => $hash) {
            if (! $this->safe($file)) {
                throw new RuntimeException("Illegal path $file");
            }
            $content = $zip->getFromName($file);
            if ($content === false || ! hash_equals($hash, hash('sha256', $content))) {
                throw new RuntimeException("Checksum mismatch: $file");
            }
        }

        return $release;
    }

    public function install(string $archive, string $channel = 'stable', ?string $root = null): UpdateRecord
    {
        $root ??= base_path();
        $lock = Cache::lock('platform.update', 900);
        $lock->get() || throw new RuntimeException(__('Es läuft bereits ein Update.'));
        // Keep going when the browser or a proxy gives up waiting.
        ignore_user_abort(true);
        @set_time_limit(0);
        try {
            $zip = new ZipArchive;
            // Closing an archive that never opened throws and would hide this message.
            $zip->open($archive) === true || throw new RuntimeException(__('Das heruntergeladene Paket ist keine lesbare ZIP-Datei.'));
            try {
                return $this->apply($zip, $channel, $root);
            } finally {
                $zip->close();
            }
        } finally {
            $lock->release();
        }
    }

    private function apply(ZipArchive $zip, string $channel, string $root): UpdateRecord
    {
        $release = $this->inspect($zip, $channel);
        foreach (array_keys($release['files']) as $file) {
            $this->writable("$root/$file") || throw new RuntimeException(__('Keine Schreibrechte für :file', ['file' => $file]));
        }
        $installed = json_decode((string) @file_get_contents("$root/release.json"), true)['files'] ?? [];
        $manifest = $zip->getFromName('release.json');
        $record = UpdateRecord::create(['from_version' => config('platform.version'), 'to_version' => $release['version'], 'status' => 'running', 'log' => '']);
        $backup = $this->backups->create();
        if ($backup->status !== 'complete') {
            $record->update(['status' => 'failed', 'log' => 'Backup before update failed']);
            throw new RuntimeException('Backup before update failed');
        }

        $previous = [];
        Artisan::call('down', ['--retry' => 60]);
        try {
            foreach (array_keys($release['files']) as $file) {
                $target = "$root/$file";
                $previous[$file] = is_file($target) ? file_get_contents($target) : null;
                File::ensureDirectoryExists(dirname($target));
                file_put_contents($target, $zip->getFromName($file)) !== false || throw new RuntimeException("Cannot write $file");
            }
            // Laravel rebuilds these from the new packages.
            File::delete(["$root/bootstrap/cache/packages.php", "$root/bootstrap/cache/services.php"]);
            Artisan::call('migrate', ['--force' => true]);
            // Files that the previous release had and this one no longer has.
            foreach (array_keys(array_diff_key($installed, $release['files'])) as $file) {
                if ($this->safe($file)) {
                    File::delete("$root/$file");
                }
            }
            file_put_contents("$root/release.json", $manifest);
            Artisan::call('optimize:clear');
            $record->update(['status' => 'installed', 'log' => Artisan::output()]);
            // Long running workers and the opcode cache still hold the old code.
            Artisan::call('queue:restart');
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
        } catch (Throwable $e) {
            foreach ($previous as $file => $content) {
                $content === null ? @unlink("$root/$file") : file_put_contents("$root/$file", $content);
            }
            $this->backups->restore($backup);
            // The restore removed the record written above.
            $record = UpdateRecord::create(['from_version' => config('platform.version'), 'to_version' => $release['version'], 'status' => 'rolled_back', 'log' => $e->getMessage()]);
        } finally {
            Artisan::call('up');
        }

        return $record;
    }

    private function safe(string $file): bool
    {
        return ! str_contains($file, '..') && ! str_starts_with($file, '/') && ! preg_match(self::PROTECTED, $file);
    }

    private function writable(string $path): bool
    {
        while (! file_exists($path)) {
            $path = dirname($path);
        }

        return is_writable($path);
    }
}
