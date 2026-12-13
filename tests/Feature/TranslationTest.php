<?php

namespace Tests\Feature;

use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_english_pack_is_complete_and_keeps_placeholders(): void
    {
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        $keys = require base_path('tests/extract-strings.php');
        $this->assertSame([], array_values(array_diff($keys, array_keys($en))));
        foreach ($en as $german => $english) {
            preg_match_all('/:[a-z]+\b/', $german, $a);
            preg_match_all('/:[a-z]+\b/', $english, $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], $german);
        }
    }

    public function test_interface_follows_the_browser_language(): void
    {
        $this->withHeader('Accept-Language', 'en-GB')->get('/login')->assertSee('Stay signed in');
        $this->withHeader('Accept-Language', 'de-CH')->get('/login')->assertSee('Angemeldet bleiben');
    }
}
