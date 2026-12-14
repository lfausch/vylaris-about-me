<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EditorTest extends TestCase
{
    public function test_saving_blocks_keeps_the_look_chosen_on_the_design_page(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, 'mine');
        $this->actingAs($user)->put("/design/{$profile->id}", ['links' => 'grid', 'primary' => '#ff0000']);
        $this->putJson("/profiles/{$profile->id}/draft", ['components' => [], 'design' => ['layout' => 'flow', 'primary' => '#000000']])->assertOk();
        $this->assertSame('grid', $profile->fresh()->design['links']);
        $this->assertSame('#ff0000', $profile->fresh()->design['primary']);
    }

    public function test_pictures_can_be_uploaded_from_the_editor(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, 'mine');
        $this->actingAs($user)->postJson("/profiles/{$profile->id}/upload", ['file' => UploadedFile::fake()->image('me.png', 100, 100)])
            ->assertOk()->assertJsonStructure(['uuid', 'name', 'mime']);
        $this->guest()->actingAs($this->user('b@example.com'))->postJson("/profiles/{$profile->id}/upload", ['file' => UploadedFile::fake()->image('x.png')])->assertNotFound();
    }
}
