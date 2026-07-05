<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactInfo;
use App\Models\Education;
use App\Models\Experience;
use App\Models\ExperienceRole;
use App\Models\ExperienceStack;
use App\Models\Interest;
use App\Models\JourneyStep;
use App\Models\Profile;
use App\Models\ProfilePhoto;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\Social;
use App\Models\SpokenLanguage;
use Illuminate\Database\Eloquent\Model;

/**
 * Captures and restores a complete, id-preserving snapshot of every content
 * entity. Snapshots power the version history: each admin mutation stores one,
 * and restoring rewrites the content tables to a previous point in time.
 *
 * Ids are preserved so foreign keys (e.g. skills → skill_categories) stay valid
 * across a restore.
 */
class ContentSnapshot
{
    public function capture(): array
    {
        return [
            'profile' => $this->captureProfile(),
            'profile_photos' => $this->captureList(ProfilePhoto::orderBy('position')->get(), ['path']),
            'skill_categories' => SkillCategory::with('skills')->orderBy('position')->get()
                ->map(fn (SkillCategory $category) => [
                    ...$this->row($category, ['slug', 'variable', 'accent'], ['label']),
                    'skills' => $category->skills
                        ->map(fn ($skill) => $this->row($skill, ['name', 'level', 'icon']))->all(),
                ])->all(),
            'experiences' => Experience::with(['roles', 'stacks'])->orderBy('position')->get()
                ->map(fn (Experience $experience) => [
                    ...$this->row($experience, ['company', 'link']),
                    'roles' => $experience->roles->map(fn ($role) => $this->row(
                        $role,
                        ['start_date', 'end_date'],
                        ['title', 'description', 'responsibilities'],
                    ))->all(),
                    'stacks' => $experience->stacks->map(fn ($stack) => $this->row(
                        $stack,
                        ['category', 'accent', 'items'],
                    ))->all(),
                ])->all(),
            'educations' => $this->captureList(
                Education::orderBy('position')->get(),
                ['school', 'link'],
                ['credential', 'period', 'description'],
            ),
            'journey_steps' => $this->captureList(
                JourneyStep::orderBy('position')->get(),
                ['icon'],
                ['title', 'era', 'description', 'tags'],
            ),
            'interests' => $this->captureList(
                Interest::orderBy('position')->get(),
                ['key', 'is_main'],
                ['label'],
            ),
            'spoken_languages' => $this->captureList(
                SpokenLanguage::orderBy('position')->get(),
                ['key', 'level'],
                ['label'],
            ),
            'socials' => $this->captureList(Social::orderBy('position')->get(), ['label', 'href', 'icon']),
            'contact_infos' => $this->captureList(
                ContactInfo::orderBy('position')->get(),
                ['type', 'value', 'href', 'icon'],
                ['label'],
            ),
        ];
    }

    public function restore(array $data): void
    {
        $this->clear();

        $this->restoreProfile($data['profile']);

        foreach ($data['skill_categories'] as $categoryRow) {
            $skills = $categoryRow['skills'];
            unset($categoryRow['skills']);
            $category = $this->recreate(new SkillCategory, $categoryRow, ['label']);

            foreach ($skills as $skillRow) {
                $skillRow['skill_category_id'] = $category->id;
                $this->recreate(new Skill, $skillRow);
            }
        }

        foreach ($data['experiences'] as $experienceRow) {
            $roles = $experienceRow['roles'];
            $stacks = $experienceRow['stacks'];
            unset($experienceRow['roles'], $experienceRow['stacks']);
            $experience = $this->recreate(new Experience, $experienceRow);

            foreach ($roles as $roleRow) {
                $roleRow['experience_id'] = $experience->id;
                $this->recreate(new ExperienceRole, $roleRow, ['title', 'description', 'responsibilities']);
            }
            foreach ($stacks as $stackRow) {
                $stackRow['experience_id'] = $experience->id;
                $this->recreate(new ExperienceStack, $stackRow);
            }
        }

        $this->restoreList($data['educations'], Education::class, ['credential', 'period', 'description']);
        $this->restoreList($data['journey_steps'], JourneyStep::class, ['title', 'era', 'description', 'tags']);
        $this->restoreList($data['interests'], Interest::class, ['label']);
        $this->restoreList($data['spoken_languages'], SpokenLanguage::class, ['label']);
        $this->restoreList($data['socials'], Social::class);
        $this->restoreList($data['contact_infos'], ContactInfo::class, ['label']);
        $this->restoreList($data['profile_photos'] ?? [], ProfilePhoto::class);
    }

    private function captureProfile(): array
    {
        $profile = Profile::first();

        return $this->row(
            $profile,
            ['name', 'handle', 'host', 'avatar', 'email', 'location', 'timezone', 'experience_since', 'avatar_interval'],
            ['bio', 'roles'],
        );
    }

    private function restoreProfile(array $row): void
    {
        Profile::query()->delete();
        $this->recreate(new Profile, $row, ['bio', 'roles']);
    }

    private function captureList($models, array $plain, array $translatable = []): array
    {
        return $models->map(fn (Model $model) => $this->row($model, $plain, $translatable))->all();
    }

    private function restoreList(array $rows, string $modelClass, array $translatable = []): void
    {
        foreach ($rows as $row) {
            $this->recreate(new $modelClass, $row, $translatable);
        }
    }

    /**
     * Serialize one model to a plain array, keeping its id and resolving every
     * translatable field to its full {en, fr} map.
     */
    private function row(Model $model, array $plain, array $translatable = []): array
    {
        $row = ['id' => $model->id];

        if ($model->getAttribute('position') !== null) {
            $row['position'] = $model->position;
        }

        foreach ($plain as $field) {
            $value = $model->{$field};
            $row[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        foreach ($translatable as $field) {
            $row[$field] = $model->getTranslations($field);
        }

        return $row;
    }

    private function recreate(Model $model, array $row, array $translatable = []): Model
    {
        foreach ($row as $field => $value) {
            if (in_array($field, $translatable, true)) {
                $model->setTranslations($field, $value);

                continue;
            }
            $model->{$field} = $value;
        }

        $model->save();

        return $model;
    }

    private function clear(): void
    {
        Skill::query()->delete();
        SkillCategory::query()->delete();
        ExperienceStack::query()->delete();
        ExperienceRole::query()->delete();
        Experience::query()->delete();
        Education::query()->delete();
        JourneyStep::query()->delete();
        Interest::query()->delete();
        SpokenLanguage::query()->delete();
        Social::query()->delete();
        ContactInfo::query()->delete();
        ProfilePhoto::query()->delete();
    }
}
