<?php

namespace Tests\Feature\Album;

use App\Album\Store\FirestoreStore;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FirestoreStoreTest extends TestCase
{
    private const DOCS = 'https://firestore.googleapis.com/v1/projects/demo-project/databases/(default)/documents';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            'metadata.google.internal/*' => Http::response(['access_token' => 'meta-token', 'expires_in' => 3599]),
            self::DOCS.'/album_users/missing' => Http::response(['error' => ['code' => 404]], 404),
            self::DOCS.'/album_users/u_1' => Http::response(['fields' => ['name' => ['stringValue' => 'Sergiu']]]),
            self::DOCS.'/album_users?*' => Http::response(['documents' => []]),
            self::DOCS.'/album_quiz*' => Http::response(['documents' => [[
                'name' => 'projects/demo-project/databases/(default)/documents/album_quiz/q1',
                'fields' => [
                    'options' => ['arrayValue' => ['values' => [['stringValue' => 'A'], ['stringValue' => 'B']]]],
                    'correct' => ['integerValue' => '1'],
                    'meta' => ['mapValue' => ['fields' => ['ok' => ['booleanValue' => true]]]],
                ],
            ]]]),
            self::DOCS.':commit' => Http::response([]),
        ]);
    }

    public function test_reads_decode_values(): void
    {
        $store = new FirestoreStore('demo-project', '(default)', 'album_');

        $this->assertNull($store->get('users', 'missing'));
        $this->assertSame(['name' => 'Sergiu'], $store->get('users', 'u_1'));
        $this->assertSame(['q1' => ['options' => ['A', 'B'], 'correct' => 1, 'meta' => ['ok' => true]]], $store->list('quiz'));
    }

    public function test_writes_use_masks_transforms_and_quoted_paths(): void
    {
        $store = new FirestoreStore('demo-project', '(default)', 'album_');

        $store->increment('state', 'live', 'hearts.u_1.count', ['hearts.u_1.last_at' => 'now']);
        $store->put('quiz', 'q1', ['options' => ['A', 'B'], 'notes.u-dash' => null]);
        $store->delete('letters', 'l1');

        $writes = collect(Http::recorded())->map(fn ($pair) => $pair[0])
            ->filter(fn ($r) => str_ends_with($r->url(), ':commit'))
            ->map(fn ($r) => json_decode($r->body(), true)['writes'][0])
            ->values();

        $this->assertSame('projects/demo-project/databases/(default)/documents/album_state/live', $writes[0]['update']['name']);
        $this->assertSame(['hearts.u_1.last_at'], $writes[0]['updateMask']['fieldPaths']);
        $this->assertSame(['stringValue' => 'now'], $writes[0]['update']['fields']['hearts']['mapValue']['fields']['u_1']['mapValue']['fields']['last_at']);
        $this->assertSame([['fieldPath' => 'hearts.u_1.count', 'increment' => ['integerValue' => '1']]], $writes[0]['updateTransforms']);

        $this->assertSame(['options', 'notes.`u-dash`'], $writes[1]['updateMask']['fieldPaths']);
        $this->assertSame(['values' => [['stringValue' => 'A'], ['stringValue' => 'B']]], $writes[1]['update']['fields']['options']['arrayValue']);

        $this->assertSame('projects/demo-project/databases/(default)/documents/album_letters/l1', $writes[2]['delete']);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer meta-token') || str_contains($r->url(), 'metadata'));
    }

    public function test_rejects_unsafe_ids(): void
    {
        $this->expectException(\RuntimeException::class);
        (new FirestoreStore('demo-project', '(default)', 'album_'))->get('users', '../other');
    }

    public function test_list_many_fetches_collections_in_one_parallel_round(): void
    {
        $store = new FirestoreStore('demo-project', '(default)', 'album_');

        $result = $store->listMany(['quiz', 'users']);

        $this->assertSame(['options' => ['A', 'B'], 'correct' => 1, 'meta' => ['ok' => true]], $result['quiz']['q1']);
        $this->assertArrayHasKey('users', $result);
    }

    public function test_a_given_token_skips_the_metadata_server(): void
    {
        (new FirestoreStore('demo-project', '(default)', 'album_', 'local-token'))->get('users', 'u_1');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer local-token'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'metadata.google.internal'));
    }
}
