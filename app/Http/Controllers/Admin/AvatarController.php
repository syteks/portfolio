<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Content\PersistContentChange;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderRequest;
use App\Http\Requests\Admin\UploadAvatarRequest;
use App\Models\ProfilePhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Manages the rotating hero photos. Files are stored on the configured avatar
 * disk (local in dev, GCS in prod); each mutation is versioned + cache-busting
 * like every other content change.
 */
class AvatarController extends Controller
{
    public function __construct(private readonly PersistContentChange $persist)
    {
    }

    public function store(UploadAvatarRequest $request): JsonResponse
    {
        $path = $request->file('photo')->store('avatars', $this->disk());

        $photo = $this->persist->run('Added a hero photo', fn () => ProfilePhoto::create([
            'path' => $path,
            'position' => (ProfilePhoto::max('position') ?? -1) + 1,
        ]));

        return response()->json(['id' => $photo->id, 'url' => $photo->url], 201);
    }

    public function destroy(int $id): JsonResponse
    {
        $photo = ProfilePhoto::findOrFail($id);

        $this->persist->run("Deleted hero photo #{$id}", function () use ($photo): void {
            Storage::disk($this->disk())->delete($photo->path);
            $photo->delete();
        });

        return response()->json(null, 204);
    }

    public function reorder(ReorderRequest $request): JsonResponse
    {
        $ids = $request->validated()['ids'];

        $this->persist->run('Reordered hero photos', function () use ($ids): void {
            foreach ($ids as $position => $id) {
                ProfilePhoto::whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->json(
            ProfilePhoto::orderBy('position')->get()->map(fn (ProfilePhoto $photo) => [
                'id' => $photo->id,
                'url' => $photo->url,
            ]),
        );
    }

    private function disk(): string
    {
        return config('portfolio.avatar_disk');
    }
}
