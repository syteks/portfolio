<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'handle' => ['required', 'string'],
            'host' => ['required', 'string'],
            'avatar' => ['required', 'string'],
            'email' => ['required', 'email'],
            'location' => ['required', 'string'],
            'timezone' => ['required', 'string'],
            'experience_since' => ['required', 'integer', 'min:1990', 'max:'.date('Y')],
            'avatar_interval' => ['required', 'integer', 'min:1', 'max:60'],
            'bio.en' => ['required', 'string'],
            'bio.fr' => ['required', 'string'],
            'roles.en' => ['present', 'array'],
            'roles.en.*' => ['string'],
            'roles.fr' => ['present', 'array'],
            'roles.fr.*' => ['string'],
        ];
    }
}
