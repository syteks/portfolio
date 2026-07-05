<?php

declare(strict_types=1);

namespace App\Content;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Describes one editable content entity for the generic admin CRUD engine:
 * which model backs it, which fields are plain vs. translatable, its validation
 * rules, and how it serializes for the dashboard. Nested entities (e.g.
 * experiences) override fill/afterSave/serialize; flat ones need only declare
 * their fields and rules.
 */
abstract class ContentResource
{
    /** @return class-string<Model> */
    abstract public function model(): string;

    /** @return array<int, string> Plain (non-translatable) fillable attributes. */
    abstract public function attributes(): array;

    /** @return array<int, string> Translatable attributes stored as {en, fr}. */
    public function translatable(): array
    {
        return [];
    }

    /** @return array<int, string> Relations to eager-load. */
    public function with(): array
    {
        return [];
    }

    /** @return array<string, mixed> Validation rules for a create/update payload. */
    abstract public function rules(): array;

    public function query(): Builder
    {
        return $this->model()::query()->with($this->with())->orderBy('position');
    }

    public function find(int|string $id): Model
    {
        return $this->model()::with($this->with())->findOrFail($id);
    }

    public function make(): Model
    {
        return new ($this->model())();
    }

    public function fill(Model $model, array $data): void
    {
        foreach ($this->attributes() as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $model->{$attribute} = $data[$attribute];
            }
        }

        foreach ($this->translatable() as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $model->setTranslations($attribute, $data[$attribute]);
            }
        }
    }

    /** Hook for persisting related rows once the parent has an id. */
    public function afterSave(Model $model, array $data): void
    {
    }

    public function serialize(Model $model): array
    {
        $serialized = ['id' => $model->id, 'position' => $model->position];

        foreach ($this->attributes() as $attribute) {
            $value = $model->{$attribute};
            $serialized[$attribute] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        foreach ($this->translatable() as $attribute) {
            $serialized[$attribute] = $model->getTranslations($attribute);
        }

        return $serialized;
    }
}
