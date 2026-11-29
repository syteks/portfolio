<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Albums;
use App\Album\Content\Markdown;
use App\Album\Content\Photos;
use App\Album\Permissions;
use App\Album\Timeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AlbumController extends ApiController
{
    public function store(Request $request, Albums $albums): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'emoji' => ['nullable', 'string', 'max:16'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ]);

        $key = $albums->create($this->me()['id'], trim($data['title']), $data['subtitle'] ?? null, $data['emoji'] ?? null, self::cleanDate($data['date'] ?? null));
        $this->changed();

        return response()->json(['key' => $key], 201);
    }

    public function show(Albums $albums, Photos $photos, Timeline $timeline, string $album): JsonResponse
    {
        abort_unless($albums->exists($album), 404);

        $meta = $albums->meta($album);
        $me = $this->me();
        $isYear = Albums::isYear($album);
        $notes = [];

        foreach ($this->accounts()->all() as $uid => $user) {
            $body = $meta['notes'][$uid] ?? null;
            $notes[] = [
                'user' => $uid,
                'name' => $user['name'] ?? '',
                'html' => Markdown::render($body),
                'body' => $uid === $me['id'] ? ($body ?? '') : null,
            ];
        }

        $years = $albums->years();

        return response()->json([
            'key' => $album,
            'kind' => $isYear ? 'year' : 'custom',
            'label' => $albums->label($album, $meta),
            'title' => $meta['title'] ?? null,
            'subtitle' => $meta['subtitle'] ?? null,
            'emoji' => $meta['emoji'] ?? null,
            'date' => $meta['date'] ?? null,
            'cover' => $meta['cover'] ?? null,
            'can_delete' => ! $isYear && Permissions::canDeleteAlbum($me, $meta),
            'notes' => $notes,
            'photos' => array_map(fn (array $p) => [
                'id' => $p['id'],
                'caption' => $p['caption'] ?? null,
                'width' => $p['width'] ?? null,
                'height' => $p['height'] ?? null,
                'uploaded_by' => $p['uploaded_by'] ?? null,
                'taken_at' => $p['taken_at'] ?? null,
                'can_delete' => Permissions::canDeletePhoto($me, $p),
            ], $photos->forAlbum($album)),
            'previous' => $isYear && in_array((int) $album - 1, $years, true) ? (string) ((int) $album - 1) : null,
            'next' => $isYear && in_array((int) $album + 1, $years, true) ? (string) ((int) $album + 1) : null,
        ] + ($isYear ? $timeline->range((int) $album) : ['from' => null, 'to' => null, 'current' => false]));
    }

    public function update(Request $request, Albums $albums, Photos $photos, string $album): JsonResponse
    {
        abort_unless($albums->exists($album), 404);

        $data = $request->validate([
            'title' => [Albums::isYear($album) ? 'sometimes' : 'filled', 'nullable', 'string', 'max:120'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:300'],
            'cover' => ['sometimes', 'nullable', 'string', 'regex:/^[a-f0-9]{16}$/'],
            'emoji' => ['sometimes', 'nullable', 'string', 'max:16'],
            'date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ]);

        if (! empty($data['cover']) && (string) ($photos->find($data['cover'])['album'] ?? '') !== $album) {
            abort(422, 'That photo is not in this album.');
        }

        $albums->update($album, $data);
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function destroy(Albums $albums, string $album): JsonResponse
    {
        abort_unless($albums->exists($album), 404);
        abort_if(Albums::isYear($album), 422, 'Yearly albums stay. You can empty them instead.');
        abort_unless(Permissions::canDeleteAlbum($this->me(), $albums->meta($album)), 403, 'Only the person who made this album can delete it.');

        $albums->delete($album);
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function note(Request $request, Albums $albums, string $album): JsonResponse
    {
        abort_unless($albums->exists($album), 404);

        $data = $request->validate(['body' => ['nullable', 'string', 'max:20000']]);
        $albums->setNote($album, $this->me()['id'], $data['body'] ?? null);
        $this->changed();

        return response()->json(['html' => Markdown::render($data['body'] ?? null)]);
    }

    public function upload(Request $request, Albums $albums, Photos $photos, string $album): JsonResponse
    {
        abort_unless($albums->exists($album), 404);

        $data = $request->validate([
            'photo' => ['required', 'file', 'max:20480', 'mimetypes:image/jpeg,image/png,image/webp,image/gif'],
            'caption' => ['nullable', 'string', 'max:200'],
            'taken_at' => ['nullable', 'date'],
        ]);

        $photo = $photos->add($album, $data['photo']->getRealPath(), $this->me()['id'], $data['caption'] ?? null, $data['taken_at'] ?? null);

        abort_if($photo === null, 422, 'That file could not be read as a photo.');
        $this->changed();

        return response()->json(['id' => $photo['id']], 201);
    }

    public function caption(Request $request, Photos $photos, string $photo): JsonResponse
    {
        abort_if($photos->find($photo) === null, 404);

        $data = $request->validate(['caption' => ['nullable', 'string', 'max:200']]);
        $photos->setCaption($photo, $data['caption'] ?? null);
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function move(Request $request, Photos $photos, string $photo): JsonResponse
    {
        abort_if($photos->find($photo) === null, 404);

        $data = $request->validate(['direction' => ['required', 'integer', 'in:-1,1']]);
        $photos->move($photo, (int) $data['direction']);
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function destroyPhoto(Photos $photos, string $photo): JsonResponse
    {
        $found = $photos->find($photo);

        abort_if($found === null, 404);
        abort_unless(Permissions::canDeletePhoto($this->me(), $found), 403, 'Only the person who uploaded it can delete it.');

        $photos->delete($photo);
        $this->changed();

        return response()->json(['ok' => true]);
    }
}
