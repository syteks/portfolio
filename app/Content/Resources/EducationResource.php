<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\Education;

class EducationResource extends ContentResource
{
    public function model(): string
    {
        return Education::class;
    }

    public function attributes(): array
    {
        return ['school', 'link'];
    }

    public function translatable(): array
    {
        return ['credential', 'period', 'description'];
    }

    public function rules(): array
    {
        return [
            'school' => ['required', 'string'],
            'link' => ['nullable', 'string'],
            'credential.en' => ['required', 'string'],
            'credential.fr' => ['required', 'string'],
            'period.en' => ['required', 'string'],
            'period.fr' => ['required', 'string'],
            'description.en' => ['required', 'string'],
            'description.fr' => ['required', 'string'],
        ];
    }
}
