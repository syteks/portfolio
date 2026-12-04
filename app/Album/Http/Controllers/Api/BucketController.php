<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Bucket;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BucketController extends ApiController
{
    public function index(Bucket $bucket): JsonResponse
    {
        $me = $this->me();

        return response()->json(['items' => array_map(fn (array $item) => [
            'id' => $item['id'],
            'title' => $item['title'] ?? '',
            'added_by' => $item['added_by'] ?? null,
            'created_at' => $item['created_at'] ?? null,
            'done_at' => $item['done_at'] ?? null,
            'done_by' => $item['done_by'] ?? null,
            'note' => $item['note'] ?? null,
            'has_photo' => $item['has_photo'],
            'can_delete' => Permissions::canDeleteBucketItem($me, $item),
        ], $bucket->all())]);
    }

    public function store(Request $request, Bucket $bucket): JsonResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:160']]);
        $bucket->add($this->me()['id'], trim($data['title']));
        $this->changed();

        return $this->index($bucket)->setStatusCode(201);
    }

    public function complete(Request $request, Bucket $bucket, string $item): JsonResponse
    {
        $found = $bucket->find($item);

        abort_if($found === null, 404);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'file', 'max:20480', 'mimetypes:image/jpeg,image/png,image/webp,image/gif'],
        ]);

        $ok = $bucket->complete($found, $this->me()['id'], $data['note'] ?? null, isset($data['photo']) ? $data['photo']->getRealPath() : null);

        abort_unless($ok, 422, 'That file could not be read as a photo.');
        $this->changed();

        return $this->index($bucket);
    }

    public function reopen(Bucket $bucket, string $item): JsonResponse
    {
        $found = $bucket->find($item);

        abort_if($found === null, 404);

        $bucket->reopen($found);
        $this->changed();

        return $this->index($bucket);
    }

    public function destroy(Bucket $bucket, string $item): JsonResponse
    {
        $found = $bucket->find($item);

        abort_if($found === null, 404);
        abort_unless(Permissions::canDeleteBucketItem($this->me(), $found), 403);

        $bucket->delete($found);
        $this->changed();

        return $this->index($bucket);
    }
}
