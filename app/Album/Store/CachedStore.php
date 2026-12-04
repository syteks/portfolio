<?php

namespace App\Album\Store;

/** Per-request memo in front of the real store; any write drops that collection's cache. */
final class CachedStore implements AlbumStore
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $lists = [];

    public function __construct(private readonly AlbumStore $inner) {}

    public function get(string $collection, string $id): ?array
    {
        if (isset($this->lists[$collection])) {
            return $this->lists[$collection][$id] ?? null;
        }

        return $this->inner->get($collection, $id);
    }

    public function list(string $collection): array
    {
        return $this->lists[$collection] ??= $this->inner->list($collection);
    }

    public function listMany(array $collections): array
    {
        $missing = array_values(array_diff($collections, array_keys($this->lists)));

        if ($missing) {
            $this->lists += $this->inner->listMany($missing);
        }

        return array_intersect_key($this->lists, array_flip($collections));
    }

    /** Loads these collections in one parallel round so later reads in this request are free. */
    public function warm(array $collections): void
    {
        $this->listMany($collections);
    }

    public function put(string $collection, string $id, array $fields): void
    {
        unset($this->lists[$collection]);
        $this->inner->put($collection, $id, $fields);
    }

    public function delete(string $collection, string $id): void
    {
        unset($this->lists[$collection]);
        $this->inner->delete($collection, $id);
    }

    public function increment(string $collection, string $id, string $field, array $set = [], int $by = 1): void
    {
        unset($this->lists[$collection]);
        $this->inner->increment($collection, $id, $field, $set, $by);
    }
}
