<?php

namespace App\Services;

use App\Models\UpdateRecord;
use Illuminate\Support\Facades\Artisan;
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
        foreach ($release['files'] as $file => $hash) {
            if (str_contains($file, '..') || str_starts_with($file, '/') || preg_match(self::PROTECTED, $file)) {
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
        $zip = new ZipArchive;
        $zip->open($archive) === true || throw new RuntimeException('Cannot read archive');
        $release = $this->inspect($zip, $channel);
        $record = UpdateRecord::create(['from_version' => config('platform.version'), 'to_version' => $release['version'], 'status' => 'running', 'log' => '']);
        $backup = $this->backups->create();
        $backup->status === 'complete' || throw new RuntimeException('Backup before update failed');

        $previous = [];
        Artisan::call('down', ['--retry' => 60]);
        try {
            foreach (array_keys($release['files']) as $file) {
                $target = "$root/$file";
                $previous[$file] = is_file($target) ? file_get_contents($target) : null;
                File::ensureDirectoryExists(dirname($target));
                file_put_contents($target, $zip->getFromName($file)) !== false || throw new RuntimeException("Cannot write $file");
            }
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('optimize:clear');
            $record->update(['status' => 'installed', 'log' => Artisan::output()]);
        } catch (Throwable $e) {
            foreach ($previous as $file => $content) {
                $content === null ? @unlink("$root/$file") : file_put_contents("$root/$file", $content);
            }
            $this->backups->restore($backup);
            // The restore removed the record written above.
            $record = UpdateRecord::create(['from_version' => config('platform.version'), 'to_version' => $release['version'], 'status' => 'rolled_back', 'log' => $e->getMessage()]);
        } finally {
            Artisan::call('up');
            $zip->close();
        }

        return $record;
    }
}
