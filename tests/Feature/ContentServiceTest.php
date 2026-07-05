<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ContentService;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_payload_splits_structure_and_both_locale_messages(): void
    {
        $payload = app(ContentService::class)->payload();

        $this->assertArrayHasKey('structure', $payload);
        $this->assertArrayHasKey('messages', $payload);
        $this->assertArrayHasKey('en', $payload['messages']);
        $this->assertArrayHasKey('fr', $payload['messages']);
    }

    public function test_structure_is_language_neutral_and_ordered(): void
    {
        $structure = app(ContentService::class)->payload()['structure'];

        $this->assertSame(2019, $structure['profile']['experienceSince']);
        $this->assertCount(5, $structure['skillCategories']);
        $this->assertSame('Aylo', $structure['experiences'][0]['company']);
        $this->assertNull($structure['experiences'][0]['roles'][0]['date']['end']);
    }

    public function test_messages_carry_translated_prose_per_locale(): void
    {
        $messages = app(ContentService::class)->payload()['messages'];

        $this->assertSame('Développeur Backend Senior', $messages['fr']['hero']['roles'][0]);
        $this->assertSame('Languages', $messages['en']['skills']['categories']['languages']);
        $this->assertSame('Langages', $messages['fr']['skills']['categories']['languages']);
    }
}
