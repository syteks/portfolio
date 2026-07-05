<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContentVersion;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_restoring_the_delete_version_brings_the_resource_back(): void
    {
        $skillsAtStart = Skill::count();
        $skill = Skill::first();
        $id = $skill->id;

        // Deleting records a version whose payload is the state *before* the delete.
        $this->deleteJson("/api/admin/skills/{$id}")->assertNoContent();
        $this->assertSame($skillsAtStart - 1, Skill::count());
        $this->assertDatabaseMissing('skills', ['id' => $id]);

        // Restoring that version undoes the delete — the skill (same id) returns.
        $version = ContentVersion::latest('id')->first();
        $this->postJson("/api/admin/versions/{$version->id}/restore")->assertNoContent();

        $this->assertSame($skillsAtStart, Skill::count());
        $this->assertDatabaseHas('skills', ['id' => $id]);
    }

    public function test_restoring_reverts_an_edit(): void
    {
        $skill = Skill::first();
        $original = $skill->name;

        $this->putJson("/api/admin/skills/{$skill->id}", [
            'skill_category_id' => $skill->skill_category_id,
            'name' => 'Renamed',
            'level' => 50,
            'icon' => null,
        ])->assertOk();
        $this->assertSame('Renamed', $skill->fresh()->name);

        $version = ContentVersion::latest('id')->first();
        $this->postJson("/api/admin/versions/{$version->id}/restore")->assertNoContent();

        $this->assertSame($original, $skill->fresh()->name);
    }

    public function test_version_history_lists_recent_changes(): void
    {
        $skill = Skill::first();
        $this->deleteJson("/api/admin/skills/{$skill->id}")->assertNoContent();

        $this->getJson('/api/admin/versions')
            ->assertOk()
            ->assertJsonStructure([['id', 'note', 'causer', 'created_at']]);
    }
}
