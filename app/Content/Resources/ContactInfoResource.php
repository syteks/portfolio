<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\ContactInfo;

class ContactInfoResource extends ContentResource
{
    public function model(): string
    {
        return ContactInfo::class;
    }

    public function attributes(): array
    {
        return ['type', 'value', 'href', 'icon'];
    }

    public function translatable(): array
    {
        return ['label'];
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string'],
            'value' => ['required', 'string'],
            'href' => ['nullable', 'string'],
            'icon' => ['nullable', 'string'],
            'label.en' => ['required', 'string'],
            'label.fr' => ['required', 'string'],
        ];
    }
}
