<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContentVersion;
use App\Models\JourneyStep;
use App\Models\User;
use App\Support\ContentCache;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminContentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    private function validStep(): array
    {
        return [
            'icon' => 'Layers',
            'title' => ['en' => 'Ship it', 'fr' => 'Livrer'],
            'era' => ['en' => 'today', 'fr' => "aujourd'hui"],
            'description' => ['en' => 'English body', 'fr' => 'Texte français'],
            'tags' => ['en' => ['api'], 'fr' => ['api']],
        ];
    }

    public function test_it_creates_a_bilingual_entity(): void
    {
        $before = JourneyStep::count();

        $this->postJson('/api/admin/journey-steps', $this->validStep())
            ->assertCreated()
            ->assertJsonPath('title.fr', 'Livrer');

        $this->assertSame($before + 1, JourneyStep::count());
    }

    public function test_it_rejects_a_missing_french_translation(): void
    {
        $payload = $this->validStep();
        unset($payload['title']['fr']);

        $this->postJson('/api/admin/journey-steps', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('title.fr');
    }

    public function test_it_updates_and_deletes_an_entity(): void
    {
        $step = JourneyStep::first();
        $payload = $this->validStep();
        $payload['title'] = ['en' => 'Renamed', 'fr' => 'Renommé'];

        $this->putJson("/api/admin/journey-steps/{$step->id}", $payload)
            ->assertOk()
            ->assertJsonPath('title.en', 'Renamed');

        $this->deleteJson("/api/admin/journey-steps/{$step->id}")->assertNoContent();
        $this->assertDatabaseMissing('journey_steps', ['id' => $step->id]);
    }

    public function test_each_mutation_records_a_version_and_flushes_the_cache(): void
    {
        app(ContentCache::class)->payload();
        $this->assertTrue(Cache::has(ContentCache::KEY));
        $versionsBefore = ContentVersion::count();

        $this->postJson('/api/admin/journey-steps', $this->validStep())->assertCreated();

        $this->assertSame($versionsBefore + 1, ContentVersion::count());
        $this->assertFalse(Cache::has(ContentCache::KEY));
    }

    public function test_it_reorders_a_resource(): void
    {
        $ids = JourneyStep::orderBy('position')->pluck('id')->all();
        $reversed = array_reverse($ids);

        $this->postJson('/api/admin/journey-steps/reorder', ['ids' => $reversed])->assertOk();

        $this->assertSame($reversed, JourneyStep::orderBy('position')->pluck('id')->all());
    }
}
