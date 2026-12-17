<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Reads CHANGELOG.md and splits it into versions with their entries. */
class Changelog
{
    /** @return list<array{version: string, items: list<string>}> newest first, as written in the file */
    public function entries(?string $path = null): array
    {
        $text = (string) @file_get_contents($path ?? base_path('CHANGELOG.md'));
        $entries = [];

        foreach (preg_split('/^## /m', $text) as $i => $block) {
            if ($i === 0 || trim($block) === '') {
                continue;
            }
            $lines = preg_split('/\R/', trim($block));
            $version = ltrim(trim((string) array_shift($lines)), 'vV');
            $items = [];
            $open = false;
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    $open = false;
                } elseif (str_starts_with($line, '- ')) {
                    $items[] = substr($line, 2);
                    $open = true;
                } elseif ($open) {
                    $items[count($items) - 1] .= ' '.trim($line);
                } else {
                    $items[] = trim($line);
                    $open = true;
                }
            }
            $entries[] = [
                'version' => $version,
                'items' => array_map(fn (string $item) => (string) Str::inlineMarkdown($item, ['html_input' => 'strip']), $items),
            ];
        }

        return $entries;
    }

    /** «1.10.2-beta.1» becomes «1.10.2». */
    public static function base(string $version): string
    {
        return explode('-', ltrim($version, 'vV'))[0];
    }
}
