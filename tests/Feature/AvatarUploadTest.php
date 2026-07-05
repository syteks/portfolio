<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContentVersion;
use App\Models\ProfilePhoto;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
        Storage::fake(config('portfolio.avatar_disk'));
    }

    public function test_it_uploads_stores_and_versions_a_photo(): void
    {
        $versionsBefore = ContentVersion::count();

        $response = $this->postJson('/api/admin/avatars', [
            'photo' => UploadedFile::fake()->image('me.png', 400, 700),
        ])->assertCreated()->assertJsonStructure(['id', 'url']);

        $photo = ProfilePhoto::firstOrFail();
        Storage::disk(config('portfolio.avatar_disk'))->assertExists($photo->path);
        $this->assertSame($versionsBefore + 1, ContentVersion::count());
        $this->assertNotEmpty($response->json('url'));
    }

    public function test_it_rejects_a_non_image(): void
    {
        $this->postJson('/api/admin/avatars', [
            'photo' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('photo');
    }

    public function test_it_deletes_a_photo_and_its_file(): void
    {
        $this->postJson('/api/admin/avatars', [
            'photo' => UploadedFile::fake()->image('me.png'),
        ])->assertCreated();

        $photo = ProfilePhoto::firstOrFail();

        $this->deleteJson("/api/admin/avatars/{$photo->id}")->assertNoContent();

        Storage::disk(config('portfolio.avatar_disk'))->assertMissing($photo->path);
        $this->assertSame(0, ProfilePhoto::count());
    }
}
