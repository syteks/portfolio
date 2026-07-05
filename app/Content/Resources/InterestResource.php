<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\Interest;

class InterestResource extends ContentResource
{
    public function model(): string
    {
        return Interest::class;
    }

    public function attributes(): array
    {
        return ['key', 'is_main'];
    }

    public function translatable(): array
    {
        return ['label'];
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string'],
            'is_main' => ['required', 'boolean'],
            'label.en' => ['required', 'string'],
            'label.fr' => ['required', 'string'],
        ];
    }
}
