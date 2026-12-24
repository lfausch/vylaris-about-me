<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InterfaceTest extends TestCase
{
    public function test_every_page_has_a_skip_link_a_main_landmark_and_the_search_button(): void
    {
        $this->actingAs($this->user())->get('/dashboard')->assertOk()
            ->assertSee('href="#main"', false)->assertSee('id="main"', false)
            ->assertSee('data-open-palette', false)->assertSee('id="toasts"', false);
    }

    public function test_status_messages_become_toasts_with_a_fallback_without_script(): void
    {
        $this->actingAs($this->user())->withSession(['status' => 'Gespeichert.'])->get('/dashboard')
            ->assertSee('data-toast="success"', false)->assertSee('<noscript>', false);
    }

    public function test_field_errors_are_linked_to_their_input(): void
    {
        $html = $this->withViewErrors(['email' => 'Ungültig.'])->blade('<x-field name="email" label="E-Mail" />');
        $html->assertSee('aria-invalid="true"', false)->assertSee('Ungültig.');
        preg_match('/aria-describedby="([^"]+)"/', (string) $html, $m);
        $this->assertNotEmpty($m[1] ?? null);
        $html->assertSee('id="'.$m[1].'"', false);
    }

    public function test_progress_never_invents_a_value(): void
    {
        $unknown = Blade::render('<x-progress label="Import" />');
        $this->assertStringContainsString('indeterminate', $unknown);
        $this->assertStringNotContainsString('aria-valuenow', $unknown);
        $known = Blade::render('<x-progress :value="90" label="Speicher" />');
        $this->assertStringContainsString('aria-valuenow="90"', $known);
        $this->assertStringContainsString('data-tone="warning"', $known);
    }

    public function test_error_pages_offer_a_way_out(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee(__('Seite nicht gefunden'))->assertSee('href="/"', false);
    }

    public function test_empty_state_shows_title_text_and_optional_action(): void
    {
        $html = Blade::render('<x-empty title="Leer">Text<x-slot:action><a href="/x">Los</a></x-slot:action></x-empty>');
        $this->assertStringContainsString('Leer', $html);
        $this->assertStringContainsString('href="/x"', $html);
    }
}
