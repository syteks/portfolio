<?php

namespace App\Album\Store;

use RuntimeException;

/** JSON file store for local development and tests. */
final class FileStore implements AlbumStore
{
    public function __construct(private readonly string $path) {}

    public function get(string $collection, string $id): ?array
    {
        return $this->read()[$collection][$id] ?? null;
    }

    public function list(string $collection): array
    {
        return $this->read()[$collection] ?? [];
    }

    public function listMany(array $collections): array
    {
        $data = $this->read();

        return array_combine($collections, array_map(fn ($c) => $data[$c] ?? [], $collections));
    }

    public function put(string $collection, string $id, array $fields): void
    {
        $this->write(function (array $data) use ($collection, $id, $fields) {
            $doc = $data[$collection][$id] ?? [];

            foreach ($fields as $path => $value) {
                self::setPath($doc, (string) $path, $value);
            }

            $data[$collection][$id] = $doc;

            return $data;
        });
    }

    public function delete(string $collection, string $id): void
    {
        $this->write(function (array $data) use ($collection, $id) {
            unset($data[$collection][$id]);

            return $data;
        });
    }

    public function increment(string $collection, string $id, string $field, array $set = [], int $by = 1): void
    {
        $this->write(function (array $data) use ($collection, $id, $field, $set, $by) {
            $doc = $data[$collection][$id] ?? [];

            foreach ($set as $path => $value) {
                self::setPath($doc, (string) $path, $value);
            }

            self::setPath($doc, $field, (int) (self::getPath($doc, $field) ?? 0) + $by);
            $data[$collection][$id] = $doc;

            return $data;
        });
    }

    private static function setPath(array &$doc, string $path, mixed $value): void
    {
        $ref = &$doc;

        foreach (explode('.', $path) as $segment) {
            if (! isset($ref[$segment]) || ! is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }

        $ref = $value;
    }

    private static function getPath(array $doc, string $path): mixed
    {
        foreach (explode('.', $path) as $segment) {
            if (! is_array($doc) || ! array_key_exists($segment, $doc)) {
                return null;
            }
            $doc = $doc[$segment];
        }

        return $doc;
    }

    private function read(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $handle = fopen($this->path, 'r');

        try {
            flock($handle, LOCK_SH);
            $data = json_decode((string) stream_get_contents($handle), true);

            return is_array($data) ? $data : [];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @param callable(array): array $callback */
    private function write(callable $callback): void
    {
        if (! is_dir($dir = dirname($this->path)) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create {$dir}");
        }

        $handle = fopen($this->path, 'c+');

        if ($handle === false) {
            throw new RuntimeException("Cannot open {$this->path}");
        }

        try {
            flock($handle, LOCK_EX);
            $data = json_decode((string) stream_get_contents($handle), true);
            $data = $callback(is_array($data) ? $data : []);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
