<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Organization;
use App\Models\Profile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Files live on the private disk under random names and are only delivered
 * through the media controller. Images are re-encoded, which strips metadata
 * and anything hidden inside them.
 */
class MediaLibrary
{
    /** Detected mime type => stored extension. SVG and HTML are deliberately missing. */
    public const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'video/mp4' => 'mp4', 'video/webm' => 'webm',
        'audio/mpeg' => 'mp3', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/mp4' => 'm4a',
        'application/pdf' => 'pdf', 'text/plain' => 'txt', 'text/csv' => 'csv',
    ];

    public const MAX_KB = 51200;

    public function __construct(private PlanLimits $limits) {}

    public function store(Organization $organization, UploadedFile $file, array $attributes = [], ?Media $replace = null): Media
    {
        [$mime, $extension] = $this->inspect($file);
        $this->scan($file->getRealPath());

        $uuid = $replace?->uuid ?? (string) Str::uuid();
        $version = $replace ? $replace->version + 1 : 1;
        $base = "media/{$organization->id}/$uuid/$version";
        $data = ['mime' => $mime, 'path' => "$base.$extension", 'thumb_path' => null, 'width' => null, 'height' => null, 'version' => $version];

        if (str_starts_with($mime, 'image/') && $mime !== 'image/gif') {
            [$binary, $thumb, $width, $height] = $this->reencode($file->getRealPath(), $mime);
            $data = ['width' => $width, 'height' => $height, 'thumb_path' => "$base-thumb.webp"] + $data;
        } else {
            $binary = file_get_contents($file->getRealPath());
            $thumb = null;
        }
        $data['size'] = strlen($binary);

        $this->limits->ensureRoom($organization, 'storage_mb', (int) ceil($data['size'] / 1048576));

        $disk = Storage::disk('local');
        $disk->put($data['path'], $binary);
        if ($thumb) {
            $disk->put($data['thumb_path'], $thumb);
        }

        return DB::transaction(function () use ($organization, $file, $attributes, $replace, $data, $uuid) {
            if ($replace) {
                $replace->versions()->create(['version' => $replace->version, 'path' => $replace->path, 'size' => $replace->size]);
                $replace->update($data);

                return $replace;
            }

            return Media::create($data + $attributes + [
                'organization_id' => $organization->id, 'uuid' => $uuid, 'user_id' => auth()->id(),
                'name' => mb_substr($file->getClientOriginalName(), 0, 200),
            ]);
        });
    }

    private function inspect(UploadedFile $file): array
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! isset(self::TYPES[$mime]) || $file->getSize() > self::MAX_KB * 1024) {
            $this->reject(__('Dieser Dateityp oder diese Dateigrösse wird nicht unterstützt.'));
        }

        return [$mime, self::TYPES[$mime]];
    }

    private function scan(string $path): void
    {
        $handle = fopen($path, 'rb');
        $head = fread($handle, 1048576);
        fclose($handle);
        if (preg_match('/<\?php|<script\b|EICAR-STANDARD-ANTIVIRUS-TEST-FILE|^MZ|^\x7FELF/i', $head)) {
            $this->reject(__('Die Datei enthält potenziell gefährliche Inhalte.'));
        }
        // Optional virus scanner, e.g. CLAMAV_BIN=/usr/bin/clamdscan
        if ($scanner = config('platform.clamav')) {
            $result = \Illuminate\Support\Facades\Process::run([$scanner, '--no-summary', '--fdpass', $path]);
            if (! $result->successful()) {
                $this->reject(__('Die Virenprüfung hat die Datei abgelehnt.'));
            }
        }
    }

    private function reencode(string $path, string $mime): array
    {
        [$w, $h] = getimagesize($path) ?: [0, 0];
        if (! $w || $w * $h > 40_000_000) {
            $this->reject(__('Das Bild ist ungültig oder zu gross.'));
        }
        $image = @imagecreatefromstring(file_get_contents($path));
        if (! $image) {
            $this->reject(__('Das Bild ist ungültig oder zu gross.'));
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);
        $render = function (\GdImage $img, string $type): string {
            ob_start();
            match ($type) {
                'image/jpeg' => imagejpeg($img, null, 85),
                'image/png' => imagepng($img),
                default => imagewebp($img, null, 82),
            };

            return ob_get_clean();
        };
        $scale = function (int $max) use ($image, $w, $h): \GdImage {
            $factor = min(1, $max / max($w, $h));
            if ($factor === 1) {
                return $image;
            }
            $small = imagescale($image, max(1, (int) ($w * $factor)), max(1, (int) ($h * $factor)));
            imagesavealpha($small, true);

            return $small;
        };
        $main = $scale(2560);

        return [$render($main, $mime), $render($scale(480), 'image/webp'), imagesx($main), imagesy($main)];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }

    /** Where a file is referenced; deleting is refused while this is not empty. */
    public function usage(Media $media): array
    {
        $used = [];
        if (($media->organization->company['logo'] ?? null) === $media->uuid) {
            $used[] = __('Firmenlogo');
        }
        $profiles = Profile::with('components', 'publishedVersion')->where('organization_id', $media->organization_id)->get();
        foreach ($profiles as $profile) {
            $haystack = json_encode([$profile->components->pluck('config'), $profile->design, $profile->publishedVersion?->snapshot]);
            if (str_contains($haystack, $media->uuid)) {
                $used[] = $profile->title;
            }
        }
        foreach (\App\Models\Page::where('organization_id', $media->organization_id)->get() as $page) {
            if ($page->media_id === $media->id || str_contains((string) $page->body, $media->uuid)) {
                $used[] = $page->title;
            }
        }

        return $used;
    }

    public function purge(Media $media): void
    {
        $disk = Storage::disk('local');
        $disk->deleteDirectory("media/{$media->organization_id}/{$media->uuid}");
        $media->forceDelete();
    }
}
