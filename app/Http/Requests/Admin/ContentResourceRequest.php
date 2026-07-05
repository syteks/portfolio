<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Content\ContentResourceRegistry;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for a create/update on any content resource. Rules are delegated to
 * the resource resolved from the {resource} route slug, so each entity owns its
 * own validation while the controller stays generic.
 */
class ContentResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(ContentResourceRegistry::class)
            ->resolve((string) $this->route('resource'))
            ->rules();
    }
}
