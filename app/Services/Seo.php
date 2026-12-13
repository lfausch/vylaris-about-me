<?php

namespace App\Services;

class Seo
{
    /** @return array<int, array{ok:bool, text:string}> */
    public function analyse(string $title, array $seo, string $body): array
    {
        $title = $seo['title'] ?? $title;
        $description = (string) ($seo['description'] ?? '');
        $words = str_word_count(strip_tags($body));

        return [
            ['ok' => mb_strlen($title) >= 15 && mb_strlen($title) <= 60, 'text' => __('Meta-Titel mit 15 bis 60 Zeichen (aktuell :n)', ['n' => mb_strlen($title)])],
            ['ok' => mb_strlen($description) >= 70 && mb_strlen($description) <= 160, 'text' => __('Meta-Beschreibung mit 70 bis 160 Zeichen (aktuell :n)', ['n' => mb_strlen($description)])],
            ['ok' => $words >= 150, 'text' => __('Mindestens 150 Wörter Inhalt (aktuell :n)', ['n' => $words])],
            ['ok' => (bool) preg_match('/^##?\s/m', $body), 'text' => __('Zwischenüberschriften verwenden')],
            ['ok' => ! preg_match('/!\[\]\(/', $body), 'text' => __('Alle Bilder haben einen Alternativtext')],
            ['ok' => empty($seo['noindex']), 'text' => __('Indexierung ist erlaubt')],
        ];
    }
}
