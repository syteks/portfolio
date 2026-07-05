<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\SkillCategory;

class SkillCategoryResource extends ContentResource
{
    public function model(): string
    {
        return SkillCategory::class;
    }

    public function attributes(): array
    {
        return ['slug', 'variable', 'accent'];
    }

    public function translatable(): array
    {
        return ['label'];
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string'],
            'variable' => ['required', 'string'],
            'accent' => ['required', 'string'],
            'label.en' => ['required', 'string'],
            'label.fr' => ['required', 'string'],
        ];
    }
}
