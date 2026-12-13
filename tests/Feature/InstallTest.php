<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class InstallTest extends TestCase
{
    public function test_installer_runs_once_and_is_protected_by_the_token(): void
    {
        $marker = sys_get_temp_dir().'/vam-installed-'.uniqid();
        config(['platform.installed_marker' => $marker, 'platform.setup_token' => 'token123', 'platform.db_preset' => true]);

        $this->get('/login')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('name="setup_token"', false);
        $data = ['app_url' => 'http://localhost', 'db_connection' => 'sqlite', 'name' => 'Admin', 'email' => 'root@example.com',
            'password' => 'sehr-geheim-123', 'password_confirmation' => 'sehr-geheim-123', 'brand_name' => 'Meins', 'brand_primary' => '#22d3ee'];
        $this->post('/install', $data + ['setup_token' => 'wrong'])->assertSessionHasErrors('setup_token');
        $this->assertFileDoesNotExist($marker);
        $this->post('/install', $data + ['setup_token' => 'token123'])->assertRedirect('/dashboard');
        $this->assertTrue(User::where('email', 'root@example.com')->value('is_super_admin') == 1);
        $this->get('/install')->assertNotFound();
        $this->post('/install', $data)->assertNotFound();
        unlink($marker);
    }
}
