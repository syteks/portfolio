<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\JourneyStep;

class JourneyStepResource extends ContentResource
{
    public function model(): string
    {
        return JourneyStep::class;
    }

    public function attributes(): array
    {
        return ['icon'];
    }

    public function translatable(): array
    {
        return ['title', 'era', 'description', 'tags'];
    }

    public function rules(): array
    {
        return [
            'icon' => ['required', 'string'],
            'title.en' => ['required', 'string'],
            'title.fr' => ['required', 'string'],
            'era.en' => ['required', 'string'],
            'era.fr' => ['required', 'string'],
            'description.en' => ['required', 'string'],
            'description.fr' => ['required', 'string'],
            'tags.en' => ['present', 'array'],
            'tags.en.*' => ['string'],
            'tags.fr' => ['present', 'array'],
            'tags.fr.*' => ['string'],
        ];
    }
}
