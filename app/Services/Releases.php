<?php

namespace App\Services;

use App\Models\UpdateRecord;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** Finds new versions in the GitHub releases of this project and hands them to the Updater. */
class Releases
{
    private const ASSET = '/^vylaris-about-me-[\w.-]+\.zip$/';

    public function __construct(private Settings $settings, private Updater $updater) {}

    /** «stable» takes releases, «beta» takes releases and pre-releases. */
    public function channel(): string
    {
        // Installations that still have the removed «staging» channel keep getting pre-releases.
        return $this->settings->get('update.channel', 'stable') === 'stable' ? 'stable' : 'beta';
    }

    public function automatic(): bool
    {
        return $this->settings->get('update.auto', '1') === '1';
    }

    /** The newer release found by the last check, if it is still newer. */
    public function available(): ?array
    {
        $release = json_decode($this->settings->get('update.available', 'null'), true);

        return isset($release['version']) && version_compare($release['version'], config('platform.version'), '>') ? $release : null;
    }

    public function check(): ?array
    {
        $this->settings->set('update.checked_at', now()->toIso8601String());
        try {
            $releases = $this->client()->timeout(10)
                ->get(rtrim(config('platform.update_api'), '/').'/repos/'.config('platform.update_repository').'/releases', ['per_page' => 100])
                ->throw()->json();
        } catch (\Throwable $e) {
            $this->settings->set('update.error', Str::limit($e->getMessage(), 300));

            return $this->available();
        }
        $this->settings->set('update.error', null);

        $best = null;
        foreach ($releases ?? [] as $release) {
            $version = ltrim((string) ($release['tag_name'] ?? ''), 'v');
            $asset = collect($release['assets'] ?? [])->first(fn ($a) => preg_match(self::ASSET, $a['name'] ?? ''));
            if (! $asset || ($release['draft'] ?? false) || (($release['prerelease'] ?? false) && $this->channel() === 'stable')
                || ! preg_match('/^\d+\.\d+\.\d+(-[\w.]+)?$/', $version)
                || ! version_compare($version, $best['version'] ?? config('platform.version'), '>')) {
                continue;
            }
            $best = [
                'version' => $version,
                'asset' => $asset['url'],
                'url' => $release['html_url'] ?? null,
                'notes' => Str::limit((string) ($release['body'] ?? ''), 4000),
                'published_at' => $release['published_at'] ?? null,
            ];
        }
        $this->settings->set('update.available', $best ? json_encode($best) : null);

        return $best;
    }

    public function install(): UpdateRecord
    {
        $release = $this->check() ?? throw new RuntimeException(__('Keine neuere Version gefunden.'));
        $directory = storage_path('app/updates');
        File::ensureDirectoryExists($directory);
        $archive = $directory.'/'.Str::random(20).'.zip';
        try {
            // The asset address comes from the API answer; only ever talk to that host.
            str_starts_with($release['asset'], rtrim(config('platform.update_api'), '/').'/') || throw new RuntimeException('Unexpected download address');
            // GitHub redirects to its file storage; the token is not sent along to another host.
            // replaceHeaders: withHeaders would add a second Accept value and GitHub would answer with JSON.
            $this->client()->replaceHeaders(['Accept' => 'application/octet-stream'])->timeout(600)
                ->sink($archive)->get($release['asset'])->throw();

            return $this->updater->install($archive, $this->channel());
        } finally {
            File::delete($archive);
        }
    }

    /** Daily from cron: look for a new version and install it, unless switched off. */
    public function auto(): ?UpdateRecord
    {
        $release = $this->check();
        // A git checkout is updated with git, and a version that failed once waits for a person.
        if (! $release || ! $this->automatic() || ! config('platform.update_public_key') || is_dir(base_path('.git'))
            || UpdateRecord::where('to_version', $release['version'])->whereIn('status', ['rolled_back', 'failed'])->exists()) {
            return null;
        }

        return $this->install();
    }

    private function client(): PendingRequest
    {
        $client = Http::withHeaders(['Accept' => 'application/vnd.github+json', 'User-Agent' => 'vylaris-about-me']);

        return config('platform.update_token') ? $client->withToken(config('platform.update_token')) : $client;
    }
}
