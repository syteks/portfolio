<?php

namespace App\Album\Store;

/**
 * Small collection → document store. Field keys passed to put()/increment()
 * may be dotted paths ("hearts.u_ab12.count") to update nested values.
 */
interface AlbumStore
{
    /** @return array<string, mixed>|null */
    public function get(string $collection, string $id): ?array;

    /** @return array<string, array<string, mixed>> id => fields */
    public function list(string $collection): array;

    /**
     * Several collections at once (Firestore fetches them in parallel).
     *
     * @param  list<string>  $collections
     * @return array<string, array<string, array<string, mixed>>> collection => id => fields
     */
    public function listMany(array $collections): array;

    /** Creates the document or merges the given (dotted) fields into it. */
    public function put(string $collection, string $id, array $fields): void;

    public function delete(string $collection, string $id): void;

    /** Atomically increments an integer (dotted) field and merges $set into the same document. */
    public function increment(string $collection, string $id, string $field, array $set = [], int $by = 1): void;
}
