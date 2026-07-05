<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\Social;

class SocialResource extends ContentResource
{
    public function model(): string
    {
        return Social::class;
    }

    public function attributes(): array
    {
        return ['label', 'href', 'icon'];
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string'],
            'href' => ['required', 'string'],
            'icon' => ['required', 'string'],
        ];
    }
}
