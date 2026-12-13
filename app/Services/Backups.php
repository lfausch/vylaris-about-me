<?php

namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Portable backup in pure PHP: one JSON line per row plus the uploaded files.
 * Restore runs in a single transaction and swaps files only after it commits.
 */
class Backups
{
    private const SKIP = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'backups', 'migrations'];

    public function directory(): string
    {
        File::ensureDirectoryExists($dir = storage_path('app/backups'), 0700);

        return $dir;
    }

    private function tables(): array
    {
        return array_values(array_diff(Schema::getTableListing(schemaQualified: false), self::SKIP, ['sqlite_sequence']));
    }

    private function media(): string
    {
        return \Illuminate\Support\Facades\Storage::disk('local')->path('media');
    }

    public function create(): Backup
    {
        $name = 'backup-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.zip';
        $backup = Backup::create(['file' => $name]);
        $path = $this->directory().'/'.$name;
        $temp = [];
        try {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::CREATE) === true || throw new RuntimeException('Cannot create archive');
            $counts = [];
            // One transaction, so all tables reflect the same moment.
            DB::transaction(function () use ($zip, &$counts, &$temp) {
                foreach ($this->tables() as $table) {
                    $file = tempnam(sys_get_temp_dir(), 'bk');
                    $temp[] = $file;
                    $handle = fopen($file, 'w');
                    $counts[$table] = 0;
                    foreach (DB::table($table)->cursor() as $row) {
                        $row = array_map(fn ($v) => is_string($v) && ! mb_check_encoding($v, 'UTF-8') ? ['b64' => base64_encode($v)] : $v, (array) $row);
                        fwrite($handle, json_encode($row, JSON_THROW_ON_ERROR)."\n");
                        $counts[$table]++;
                    }
                    fclose($handle);
                    $zip->addFile($file, "db/$table.jsonl");
                }
            });
            if (is_dir($this->media())) {
                foreach (File::allFiles($this->media()) as $file) {
                    $zip->addFile($file->getPathname(), 'media/'.str_replace('\\', '/', $file->getRelativePathname()));
                }
            }
            $zip->addFromString('manifest.json', json_encode(['version' => config('platform.version'), 'created' => now()->toIso8601String(), 'rows' => $counts]));
            $zip->close() || throw new RuntimeException('Cannot write archive');
            chmod($path, 0600);
            $backup->update(['status' => 'complete', 'size' => filesize($path), 'checksum' => hash_file('sha256', $path)]);
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $backup->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
        } finally {
            array_map('unlink', array_filter($temp, 'is_file'));
        }

        return $backup;
    }

    public function path(Backup $backup): string
    {
        return $this->directory().'/'.basename($backup->file);
    }

    public function verify(Backup $backup): bool
    {
        $path = $this->path($backup);

        return is_file($path) && hash_equals((string) $backup->checksum, hash_file('sha256', $path));
    }

    public function restore(Backup $backup): void
    {
        $this->verify($backup) || throw new RuntimeException('Checksum mismatch');
        $zip = new ZipArchive;
        $zip->open($this->path($backup)) === true || throw new RuntimeException('Cannot read archive');
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $tables = $this->tables();
        foreach (array_keys($manifest['rows']) as $table) {
            in_array($table, $tables, true) || throw new RuntimeException("Unknown table $table");
        }

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($zip, $manifest, $tables) {
                // SQLite ignores the pragma above inside an already open transaction.
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement('PRAGMA defer_foreign_keys = ON');
                }
                foreach ($tables as $table) {
                    DB::table($table)->delete();
                }
                foreach ($manifest['rows'] as $table => $expected) {
                    $stream = $zip->getStream("db/$table.jsonl");
                    $count = 0;
                    $chunk = [];
                    while (($line = fgets($stream)) !== false) {
                        $chunk[] = array_map(fn ($v) => is_array($v) ? base64_decode($v['b64']) : $v, json_decode($line, true, flags: JSON_THROW_ON_ERROR));
                        $count++;
                        if (count($chunk) === 100) {
                            DB::table($table)->insert($chunk);
                            $chunk = [];
                        }
                    }
                    if ($chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    fclose($stream);
                    $count === $expected || throw new RuntimeException("Incomplete data for $table");
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $staging = $this->media().'.restore';
        File::deleteDirectory($staging);
        File::ensureDirectoryExists($staging);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (str_starts_with($entry, 'media/') && ! str_contains($entry, '..') && ! str_ends_with($entry, '/')) {
                $target = $staging.'/'.substr($entry, 6);
                File::ensureDirectoryExists(dirname($target));
                file_put_contents($target, $zip->getFromIndex($i));
            }
        }
        $zip->close();
        File::deleteDirectory($this->media());
        rename($staging, $this->media());
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function prune(int $keepDays): void
    {
        foreach (Backup::where('created_at', '<', now()->subDays(max(1, $keepDays)))->get() as $backup) {
            @unlink($this->path($backup));
            $backup->delete();
        }
    }
}
