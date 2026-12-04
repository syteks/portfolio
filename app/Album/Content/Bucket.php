<?php

namespace App\Album\Content;

use App\Album\AlbumFiles;
use App\Album\Store\AlbumStore;

/** bucket/{id}: title, added_by, created_at, done_at, done_by, note, photo (relative file) */
final class Bucket
{
    public function __construct(private readonly AlbumStore $store, private readonly AlbumFiles $files) {}

    /** @return list<array<string, mixed>> open items first, then done (newest first) */
    public function all(): array
    {
        $items = [];

        foreach ($this->store->list('bucket') as $id => $item) {
            $items[] = ['id' => $id, 'has_photo' => ! empty($item['photo'])] + $item;
        }

        usort($items, fn ($a, $b) => [! empty($a['done_at']), $b['done_at'] ?? '', $a['created_at'] ?? '']
            <=> [! empty($b['done_at']), $a['done_at'] ?? '', $b['created_at'] ?? '']);

        return $items;
    }

    public function find(mixed $id): ?array
    {
        if (! is_string($id) || ! ($doc = $this->store->get('bucket', $id))) {
            return null;
        }

        return ['id' => $id] + $doc;
    }

    public function add(string $uid, string $title): void
    {
        $this->store->put('bucket', bin2hex(random_bytes(8)), ['title' => $title, 'added_by' => $uid, 'created_at' => now()->toIso8601ZuluString()]);
    }

    /** Marks an item done; returns false when the photo couldn't be read as an image. */
    public function complete(array $item, string $uid, ?string $note, ?string $photoSource): bool
    {
        $photo = $item['photo'] ?? null;

        if ($photoSource !== null) {
            $relative = 'bucket/'.$item['id'].'-'.bin2hex(random_bytes(3)).'.jpg';

            if (! $this->files->store($photoSource, $relative)) {
                return false;
            }

            if ($photo) {
                $this->files->delete($photo);
            }
            $photo = $relative;
        }

        $this->store->put('bucket', $item['id'], [
            'done_at' => now()->toIso8601ZuluString(),
            'done_by' => $uid,
            'note' => $note,
            'photo' => $photo,
        ]);

        return true;
    }

    public function reopen(array $item): void
    {
        $this->store->put('bucket', $item['id'], ['done_at' => null, 'done_by' => null]);
    }

    public function delete(array $item): void
    {
        if (! empty($item['photo'])) {
            $this->files->delete($item['photo']);
        }

        $this->store->delete('bucket', $item['id']);
    }
}
