<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\Skill;

class SkillResource extends ContentResource
{
    public function model(): string
    {
        return Skill::class;
    }

    public function attributes(): array
    {
        return ['skill_category_id', 'name', 'level', 'icon'];
    }

    public function rules(): array
    {
        return [
            'skill_category_id' => ['required', 'integer', 'exists:skill_categories,id'],
            'name' => ['required', 'string'],
            'level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'icon' => ['nullable', 'string'],
        ];
    }
}
