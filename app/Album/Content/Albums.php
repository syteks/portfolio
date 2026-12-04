<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Timeline;

/**
 * albums/{key}: title, subtitle, cover (photo id), emoji, notes {user id: markdown}.
 * Two kinds of key: "1", "2"… are relationship years (always present up to the current
 * year); "c_…" are custom albums either of you creates (trip, first Christmas…).
 */
final class Albums
{
    private const YEAR = '/^[1-9][0-9]{0,2}$/';

    private const CUSTOM = '/^c_[a-f0-9]{12}$/';

    public function __construct(
        private readonly AlbumStore $store,
        private readonly Photos $photos,
        private readonly Timeline $timeline,
    ) {}

    public static function validKey(mixed $key): bool
    {
        return is_string($key) && (preg_match(self::YEAR, $key) || preg_match(self::CUSTOM, $key));
    }

    public static function isYear(string $key): bool
    {
        return (bool) preg_match(self::YEAR, $key);
    }

    /** Folder on the album volume for this album's photos. */
    public static function folder(string $key): string
    {
        return self::isYear($key) ? "year-$key" : 'custom-'.substr($key, 2);
    }

    /** @return list<int> every year from one up to the current year (plus later ones holding content) */
    public function years(): array
    {
        $max = $this->timeline->current();

        foreach (array_keys($this->store->list('albums')) as $key) {
            if (self::isYear((string) $key)) {
                $max = max($max, (int) $key);
            }
        }
        foreach ($this->photos->all() as $photo) {
            if (self::isYear((string) ($photo['album'] ?? ''))) {
                $max = max($max, (int) $photo['album']);
            }
        }

        return range(1, max(1, min($max, 999)));
    }

    /** @return array<string, array<string, mixed>> custom albums, newest first */
    public function custom(): array
    {
        $albums = array_filter($this->store->list('albums'), fn ($doc, $key) => (bool) preg_match(self::CUSTOM, (string) $key), ARRAY_FILTER_USE_BOTH);
        uasort($albums, fn ($a, $b) => strcmp($b['date'] ?? $b['created_at'] ?? '', $a['date'] ?? $a['created_at'] ?? ''));

        return $albums;
    }

    public function exists(string $key): bool
    {
        if (! self::validKey($key)) {
            return false;
        }

        return self::isYear($key) ? in_array((int) $key, $this->years(), true) : array_key_exists($key, $this->custom());
    }

    /** @return array<string, mixed> */
    public function meta(string $key): array
    {
        return $this->store->get('albums', $key) ?? [];
    }

    public function label(string $key, ?array $meta = null): string
    {
        return self::isYear($key) ? Timeline::label((int) $key) : (string) (($meta ?? $this->meta($key))['title'] ?? 'Album');
    }

    /** @return list<array<string, mixed>> */
    public function summaries(): array
    {
        $keys = [...array_map('strval', $this->years()), ...array_map('strval', array_keys($this->custom()))];

        return array_map(function (string $key) {
            $meta = $this->meta($key);
            $photos = $this->photos->forAlbum($key);
            $cover = $this->photos->find($meta['cover'] ?? null);

            return [
                'key' => $key,
                'kind' => self::isYear($key) ? 'year' : 'custom',
                'label' => $this->label($key, $meta),
                'title' => self::isYear($key) ? ($meta['title'] ?? null) : null,
                'emoji' => $meta['emoji'] ?? null,
                'date' => $meta['date'] ?? null,
                'count' => count($photos),
                'cover' => ($cover && (string) $cover['album'] === $key) ? $cover['id'] : ($photos[0]['id'] ?? null),
                'notes' => count(array_filter((array) ($meta['notes'] ?? []))),
                'created_by' => $meta['created_by'] ?? null,
            ] + (self::isYear($key) ? $this->timeline->range((int) $key) : ['from' => null, 'to' => null, 'current' => false]);
        }, $keys);
    }

    public function create(string $uid, string $title, ?string $subtitle, ?string $emoji, ?string $date): string
    {
        $key = 'c_'.bin2hex(random_bytes(6));

        $this->store->put('albums', $key, [
            'title' => $title,
            'subtitle' => $subtitle,
            'emoji' => $emoji,
            'date' => $date,
            'created_by' => $uid,
            'created_at' => now()->toIso8601ZuluString(),
        ]);

        return $key;
    }

    public function update(string $key, array $fields): void
    {
        $allowed = self::isYear($key) ? ['title', 'subtitle', 'cover'] : ['title', 'subtitle', 'cover', 'emoji', 'date'];

        $this->store->put('albums', $key, array_intersect_key($fields, array_flip($allowed)));
    }

    public function setNote(string $key, string $uid, ?string $body): void
    {
        $this->store->put('albums', $key, ["notes.$uid" => $body !== null && trim($body) !== '' ? $body : null]);
    }

    /** Custom albums only: removes the album and its photos. */
    public function delete(string $key): void
    {
        if (self::isYear($key)) {
            return;
        }

        foreach ($this->photos->forAlbum($key) as $photo) {
            $this->photos->delete($photo['id']);
        }

        $this->store->delete('albums', $key);
    }
}
