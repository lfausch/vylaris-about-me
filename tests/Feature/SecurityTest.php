<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Services\MediaLibrary;
use App\Services\SafeHttp;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_ssrf_targets_are_refused(): void
    {
        $http = app(SafeHttp::class);
        foreach (['http://127.0.0.1/', 'http://169.254.169.254/', 'http://[::1]/', 'https://internal.example/', 'file:///etc/passwd', 'https://user:pw@example.com/', 'https://example.com:22/', 'http://100.64.0.1/'] as $url) {
            try {
                $http->inspect($url);
                $this->fail("$url was accepted");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('93.184.216.34', $http->inspect('https://example.com/hook')[2]);
    }

    public function test_dangerous_uploads_are_rejected(): void
    {
        $user = $this->user();
        foreach ([
            UploadedFile::fake()->createWithContent('a.jpg', '<?php system($_GET[1]); ?>'),
            UploadedFile::fake()->createWithContent('a.txt', 'hello <script>alert(1)</script>'),
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ] as $file) {
            $this->actingAs($user)->post('/library', ['files' => [$file]])->assertSessionHasErrors('file');
        }
        $this->assertSame(0, Media::count());
    }

    public function test_media_is_private_until_published(): void
    {
        $user = $this->user();
        $media = app(MediaLibrary::class)->store($this->org($user), UploadedFile::fake()->image('p.jpg', 800, 600));
        $this->assertSame(800, $media->width);

        $this->guest()->get("/media/{$media->uuid}")->assertNotFound();
        $this->actingAs($user)->get("/media/{$media->uuid}")->assertOk();
        $this->profile($user, 'demo', [['type' => 'header', 'config' => ['avatar' => $media->uuid]]]);
        $this->guest()->get("/media/{$media->uuid}")->assertOk();
        // referenced files cannot be deleted
        $this->actingAs($user)->delete("/library/{$media->id}")->assertSessionHasErrors('media');
    }

    public function test_security_headers_and_tenant_admin_separation(): void
    {
        $this->get('/login')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Security-Policy');
        $this->actingAs($this->user())->get('/admin/users')->assertForbidden();
    }

    public function test_colour_mode_chosen_in_the_browser_is_kept(): void
    {
        $this->withUnencryptedCookie('mode', 'light')->get('/login')->assertSee('data-mode="light"', false);
    }
}
