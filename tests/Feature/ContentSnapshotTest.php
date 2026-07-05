<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Experience;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Services\ContentSnapshot;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentSnapshotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_capture_then_restore_round_trips_all_content(): void
    {
        $snapshot = app(ContentSnapshot::class);
        $captured = $snapshot->capture();

        $skillsBefore = Skill::count();
        $rolesBefore = Experience::withCount('roles')->get()->sum('roles_count');

        // Mutate away from the captured state.
        Skill::query()->limit(5)->delete();
        Experience::query()->delete();
        $this->assertLessThan($skillsBefore, Skill::count());

        $snapshot->restore($captured);

        $this->assertSame($skillsBefore, Skill::count());
        $this->assertSame($rolesBefore, Experience::withCount('roles')->get()->sum('roles_count'));
    }

    public function test_restore_preserves_translations_and_foreign_keys(): void
    {
        $snapshot = app(ContentSnapshot::class);
        $captured = $snapshot->capture();

        Skill::query()->delete();
        SkillCategory::query()->delete();

        $snapshot->restore($captured);

        $aylo = Experience::where('company', 'Aylo')->with('roles')->first();
        $this->assertSame('Développeur Logiciel Senior', $aylo->roles->first()->getTranslation('title', 'fr'));

        // Every restored skill still points at an existing category.
        $this->assertSame(0, Skill::whereNotIn('skill_category_id', SkillCategory::pluck('id'))->count());
    }
}
