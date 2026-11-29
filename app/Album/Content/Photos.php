<?php

namespace App\Album\Content;

use App\Album\AlbumFiles;
use App\Album\Store\AlbumStore;

/** photos/{id}: album, file, caption, order, uploaded_by, taken_at, width, height, source, created_at */
final class Photos
{
    public function __construct(private readonly AlbumStore $store, private readonly AlbumFiles $files) {}

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $photos = [];

        foreach ($this->store->list('photos') as $id => $photo) {
            $photos[$id] = ['id' => $id] + $photo;
        }

        uasort($photos, fn ($a, $b) => [$a['order'] ?? 0, $a['created_at'] ?? ''] <=> [$b['order'] ?? 0, $b['created_at'] ?? '']);

        return $photos;
    }

    /** @return list<array<string, mixed>> */
    public function forAlbum(string $album): array
    {
        return array_values(array_filter($this->all(), fn ($p) => (string) ($p['album'] ?? '') === $album));
    }

    public function find(mixed $id): ?array
    {
        return is_string($id) && preg_match('/^[a-f0-9]{16}$/', $id) ? ($this->all()[$id] ?? null) : null;
    }

    public function hasSource(string $source): bool
    {
        foreach ($this->all() as $photo) {
            if (($photo['source'] ?? null) === $source) {
                return true;
            }
        }

        return false;
    }

    /** Re-encodes and stores an image; null when it isn't a readable image. */
    public function add(string $album, string $sourcePath, string $uid, ?string $caption = null, ?string $takenAt = null, ?string $source = null): ?array
    {
        $id = bin2hex(random_bytes(8));
        $relative = Albums::folder($album)."/$id.jpg";

        if (! $this->files->store($sourcePath, $relative)) {
            return null;
        }

        $this->files->thumbnail($relative); // made now, so opening an album never waits on resizing
        [$width, $height] = $this->files->dimensions($relative) ?? [null, null];
        $order = max([0, ...array_map(fn ($p) => (int) ($p['order'] ?? 0), $this->forAlbum($album))]) + 1;

        $this->store->put('photos', $id, array_filter([
            'album' => $album,
            'file' => $relative,
            'caption' => $caption,
            'order' => $order,
            'uploaded_by' => $uid,
            'taken_at' => $takenAt,
            'width' => $width,
            'height' => $height,
            'source' => $source,
            'created_at' => now()->toIso8601ZuluString(),
        ], fn ($v) => $v !== null));

        return $this->find($id);
    }

    public function setCaption(string $id, ?string $caption): void
    {
        $this->store->put('photos', $id, ['caption' => $caption]);
    }

    /** Swaps the photo with its neighbour; $direction is -1 (earlier) or 1 (later). */
    public function move(string $id, int $direction): void
    {
        $photo = $this->find($id);

        if ($photo === null) {
            return;
        }

        $photos = $this->forAlbum((string) $photo['album']);
        $index = array_search($id, array_column($photos, 'id'), true);
        $neighbour = $photos[$index + $direction] ?? null;

        if ($neighbour === null) {
            return;
        }

        // Re-number the whole album so equal/missing orders can't get stuck.
        foreach ($photos as $i => $p) {
            $order = $i + 1;
            if ($p['id'] === $id) {
                $order = $index + $direction + 1;
            } elseif ($p['id'] === $neighbour['id']) {
                $order = $index + 1;
            }
            if ((int) ($p['order'] ?? 0) !== $order) {
                $this->store->put('photos', $p['id'], ['order' => $order]);
            }
        }
    }

    public function delete(string $id): void
    {
        if (($photo = $this->find($id)) === null) {
            return;
        }

        $this->files->delete((string) ($photo['file'] ?? ''));
        $this->store->delete('photos', $id);
    }
}
