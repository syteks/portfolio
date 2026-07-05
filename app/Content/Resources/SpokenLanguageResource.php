<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\SpokenLanguage;

class SpokenLanguageResource extends ContentResource
{
    public function model(): string
    {
        return SpokenLanguage::class;
    }

    public function attributes(): array
    {
        return ['key', 'level'];
    }

    public function translatable(): array
    {
        return ['label'];
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string'],
            'level' => ['required', 'string', 'in:Native,Good,Intermediate,Beginner'],
            'label.en' => ['required', 'string'],
            'label.fr' => ['required', 'string'],
        ];
    }
}
