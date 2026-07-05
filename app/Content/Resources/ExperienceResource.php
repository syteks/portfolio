<?php

declare(strict_types=1);

namespace App\Content\Resources;

use App\Content\ContentResource;
use App\Models\Experience;
use App\Models\ExperienceRole;
use App\Models\ExperienceStack;
use Illuminate\Database\Eloquent\Model;

/**
 * A company with an ordered list of roles and technology stacks. Roles and
 * stacks are replaced wholesale on each save (delete + recreate), which keeps
 * the write idempotent and the payload simple for the dashboard.
 */
class ExperienceResource extends ContentResource
{
    public function model(): string
    {
        return Experience::class;
    }

    public function attributes(): array
    {
        return ['company', 'link'];
    }

    public function with(): array
    {
        return ['roles', 'stacks'];
    }

    public function afterSave(Model $model, array $data): void
    {
        $model->roles()->delete();
        foreach ($data['roles'] as $position => $role) {
            $entry = new ExperienceRole([
                'start_date' => $role['start_date'],
                'end_date' => $role['end_date'] ?? null,
                'position' => $position,
            ]);
            $entry->setTranslations('title', $role['title']);
            $entry->setTranslations('description', $role['description']);
            $entry->setTranslations('responsibilities', $role['responsibilities']);
            $model->roles()->save($entry);
        }

        $model->stacks()->delete();
        foreach ($data['stacks'] as $position => $stack) {
            $model->stacks()->save(new ExperienceStack([
                'category' => $stack['category'],
                'accent' => $stack['accent'],
                'items' => $stack['items'],
                'position' => $position,
            ]));
        }
    }

    public function serialize(Model $model): array
    {
        return [
            'id' => $model->id,
            'position' => $model->position,
            'company' => $model->company,
            'link' => $model->link,
            'roles' => $model->roles->map(fn (ExperienceRole $role) => [
                'start_date' => $role->start_date?->format('Y-m-d'),
                'end_date' => $role->end_date?->format('Y-m-d'),
                'title' => $role->getTranslations('title'),
                'description' => $role->getTranslations('description'),
                'responsibilities' => $role->getTranslations('responsibilities'),
            ])->all(),
            'stacks' => $model->stacks->map(fn (ExperienceStack $stack) => [
                'category' => $stack->category,
                'accent' => $stack->accent,
                'items' => $stack->items,
            ])->all(),
        ];
    }

    public function rules(): array
    {
        return [
            'company' => ['required', 'string'],
            'link' => ['nullable', 'string'],
            'roles' => ['present', 'array'],
            'roles.*.start_date' => ['required', 'date'],
            'roles.*.end_date' => ['nullable', 'date'],
            'roles.*.title.en' => ['required', 'string'],
            'roles.*.title.fr' => ['required', 'string'],
            'roles.*.description.en' => ['required', 'string'],
            'roles.*.description.fr' => ['required', 'string'],
            'roles.*.responsibilities.en' => ['present', 'array'],
            'roles.*.responsibilities.en.*' => ['string'],
            'roles.*.responsibilities.fr' => ['present', 'array'],
            'roles.*.responsibilities.fr.*' => ['string'],
            'stacks' => ['present', 'array'],
            'stacks.*.category' => ['required', 'string'],
            'stacks.*.accent' => ['required', 'string'],
            'stacks.*.items' => ['present', 'array'],
            'stacks.*.items.*' => ['string'],
        ];
    }
}
