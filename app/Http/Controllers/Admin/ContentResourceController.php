<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Content\PersistContentChange;
use App\Content\ContentResourceRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentResourceRequest;
use App\Http\Requests\Admin\ReorderRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * Generic CRUD for every list content resource. The concrete entity is resolved
 * from the {resource} slug; each write flows through PersistContentChange so it
 * is transactional, versioned, and cache-busting.
 */
class ContentResourceController extends Controller
{
    public function __construct(
        private readonly ContentResourceRegistry $registry,
        private readonly PersistContentChange $persist,
    ) {
    }

    public function index(string $resource): JsonResponse
    {
        return response()->json($this->list($resource));
    }

    public function store(ContentResourceRequest $request, string $resource): JsonResponse
    {
        $definition = $this->registry->resolve($resource);
        $data = $request->validated();
        $modelClass = $definition->model();

        $model = $this->persist->run("Created {$resource}", function () use ($definition, $data, $modelClass): Model {
            $model = $definition->make();
            $definition->fill($model, $data);
            $model->position = ($modelClass::max('position') ?? -1) + 1;
            $model->save();
            $definition->afterSave($model, $data);

            return $model;
        });

        return response()->json($definition->serialize($definition->find($model->id)), 201);
    }

    public function update(ContentResourceRequest $request, string $resource, int $id): JsonResponse
    {
        $definition = $this->registry->resolve($resource);
        $data = $request->validated();

        $this->persist->run("Updated {$resource} #{$id}", function () use ($definition, $id, $data): void {
            $model = $definition->find($id);
            $definition->fill($model, $data);
            $model->save();
            $definition->afterSave($model, $data);
        });

        return response()->json($definition->serialize($definition->find($id)));
    }

    public function destroy(string $resource, int $id): JsonResponse
    {
        $definition = $this->registry->resolve($resource);

        $this->persist->run(
            "Deleted {$resource} #{$id}",
            fn () => $definition->find($id)->delete(),
        );

        return response()->json(null, 204);
    }

    public function reorder(ReorderRequest $request, string $resource): JsonResponse
    {
        $definition = $this->registry->resolve($resource);
        $ids = $request->validated()['ids'];
        $modelClass = $definition->model();

        $this->persist->run("Reordered {$resource}", function () use ($ids, $modelClass): void {
            foreach ($ids as $position => $id) {
                $modelClass::whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->json($this->list($resource));
    }

    private function list(string $resource): array
    {
        $definition = $this->registry->resolve($resource);

        return $definition->query()->get()
            ->map(fn (Model $model) => $definition->serialize($model))
            ->all();
    }
}
