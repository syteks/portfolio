<?php

namespace App\Album\Store;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firestore over REST. On Cloud Run the access token comes from the metadata server,
 * so the service account only needs roles/datastore.user — no key files. Locally a
 * short-lived token can be passed instead (gcloud auth print-access-token).
 */
final class FirestoreStore implements AlbumStore
{
    private const METADATA_TOKEN_URL = 'http://metadata.google.internal/computeMetadata/v1/instance/service-accounts/default/token';

    private ?string $token = null;

    public function __construct(
        private readonly string $project,
        private readonly string $database,
        private readonly string $prefix = '',
        ?string $token = null,
    ) {
        $this->token = $token !== null && $token !== '' ? $token : null;

        if (! preg_match('/^[a-z0-9-]{4,63}$/', $project)
            || ! preg_match('/^(\(default\)|[a-z0-9-]{1,63})$/', $database)
            || ! preg_match('/^[A-Za-z0-9_]{0,40}$/', $prefix)) {
            throw new RuntimeException('Invalid ALBUM_FIRESTORE_PROJECT / _DATABASE / _PREFIX.');
        }
    }

    public function get(string $collection, string $id): ?array
    {
        $response = $this->http()->get($this->documentsUrl().'/'.$this->path($collection, $id));

        if ($response->status() === 404) {
            return null;
        }

        return $this->decodeFields($response->throw()->json('fields') ?? []);
    }

    public function list(string $collection): array
    {
        $docs = [];
        $pageToken = null;

        do {
            $page = $this->http()->get($this->documentsUrl().'/'.$this->collection($collection), array_filter([
                'pageSize' => 300,
                'pageToken' => $pageToken,
            ]))->throw()->json();

            foreach ($page['documents'] ?? [] as $doc) {
                $docs[basename($doc['name'])] = $this->decodeFields($doc['fields'] ?? []);
            }

            $pageToken = $page['nextPageToken'] ?? null;
        } while ($pageToken);

        return $docs;
    }

    public function listMany(array $collections): array
    {
        $token = $this->token();
        $responses = Http::pool(fn ($pool) => array_map(
            fn (string $collection) => $pool->as($collection)->withToken($token)->acceptJson()->timeout(10)
                ->get($this->documentsUrl().'/'.$this->collection($collection), ['pageSize' => 300]),
            $collections,
        ));

        $result = [];

        foreach ($collections as $collection) {
            $page = $responses[$collection];

            if (! $page instanceof Response || ! $page->successful() || $page->json('nextPageToken')) {
                $result[$collection] = $this->list($collection); // error or more pages: fall back to the plain path

                continue;
            }

            $result[$collection] = [];
            foreach ($page->json('documents') ?? [] as $doc) {
                $result[$collection][basename($doc['name'])] = $this->decodeFields($doc['fields'] ?? []);
            }
        }

        return $result;
    }

    public function put(string $collection, string $id, array $fields): void
    {
        $this->commit([$this->updateWrite($collection, $id, $fields)]);
    }

    public function delete(string $collection, string $id): void
    {
        $this->commit([['delete' => $this->name($collection, $id)]]);
    }

    public function increment(string $collection, string $id, string $field, array $set = [], int $by = 1): void
    {
        $write = $this->updateWrite($collection, $id, $set);
        $write['updateTransforms'] = [['fieldPath' => $this->fieldPath($field), 'increment' => ['integerValue' => (string) $by]]];

        $this->commit([$write]);
    }

    private function updateWrite(string $collection, string $id, array $fields): array
    {
        $nested = [];
        foreach ($fields as $path => $value) {
            Arr::set($nested, (string) $path, $value);
        }

        return [
            'update' => ['name' => $this->name($collection, $id), 'fields' => (object) $this->encodeFields($nested)],
            'updateMask' => ['fieldPaths' => array_map(fn ($path) => $this->fieldPath((string) $path), array_keys($fields))],
        ];
    }

    private function commit(array $writes): void
    {
        $this->http()->post($this->documentsUrl().':commit', ['writes' => $writes])->throw();
    }

    private function documentsUrl(): string
    {
        return 'https://firestore.googleapis.com/v1/'.$this->databasePath().'/documents';
    }

    private function databasePath(): string
    {
        return 'projects/'.$this->project.'/databases/'.$this->database;
    }

    private function collection(string $collection): string
    {
        if (! preg_match('/^[a-z_]{1,40}$/', $collection)) {
            throw new RuntimeException("Invalid collection: {$collection}");
        }

        return $this->prefix.$collection;
    }

    private function path(string $collection, string $id): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,200}$/', $id)) {
            throw new RuntimeException("Invalid document id: {$id}");
        }

        return $this->collection($collection).'/'.$id;
    }

    private function name(string $collection, string $id): string
    {
        return $this->databasePath().'/documents/'.$this->path($collection, $id);
    }

    /** Quote segments that aren't plain identifiers (e.g. ids with dashes). */
    private function fieldPath(string $path): string
    {
        return implode('.', array_map(
            fn (string $segment) => preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment)
                ? $segment
                : '`'.str_replace(['\\', '`'], ['\\\\', '\\`'], $segment).'`',
            explode('.', $path),
        ));
    }

    private function http(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(10);
    }

    private function token(): string
    {
        return $this->token ??= (string) Http::withHeaders(['Metadata-Flavor' => 'Google'])
            ->timeout(3)
            ->get(self::METADATA_TOKEN_URL)
            ->throw()
            ->json('access_token');
    }

    private function encodeFields(array $fields): array
    {
        return array_map(fn (mixed $value) => $this->encode($value), $fields);
    }

    private function encode(mixed $value): array
    {
        return match (true) {
            $value === null => ['nullValue' => null],
            is_bool($value) => ['booleanValue' => $value],
            is_int($value) => ['integerValue' => (string) $value],
            is_float($value) => ['doubleValue' => $value],
            is_array($value) && $value !== [] && array_is_list($value) => ['arrayValue' => ['values' => array_map(fn ($v) => $this->encode($v), $value)]],
            is_array($value) => ['mapValue' => ['fields' => (object) $this->encodeFields($value)]],
            default => ['stringValue' => (string) $value],
        };
    }

    private function decodeFields(array $fields): array
    {
        return array_map(fn (array $value) => $this->decode($value), $fields);
    }

    private function decode(array $value): mixed
    {
        return match (array_key_first($value)) {
            'integerValue' => (int) $value['integerValue'],
            'doubleValue' => (float) $value['doubleValue'],
            'booleanValue' => (bool) $value['booleanValue'],
            'mapValue' => $this->decodeFields($value['mapValue']['fields'] ?? []),
            'arrayValue' => array_map(fn (array $v) => $this->decode($v), $value['arrayValue']['values'] ?? []),
            'nullValue' => null,
            default => reset($value),
        };
    }
}
