<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\ContentCache;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicPortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_home_bootstraps_content_into_the_page_without_an_api(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('window.__PORTFOLIO_CONTENT__', false);
        $response->assertSee('Senior Backend Developer', false);
    }

    public function test_there_is_no_public_content_api_endpoint(): void
    {
        $this->getJson('/api/content')->assertNotFound();
    }

    public function test_content_payload_is_cached_after_first_render(): void
    {
        Cache::forget(ContentCache::KEY);
        $this->assertFalse(Cache::has(ContentCache::KEY));

        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has(ContentCache::KEY));
    }
}
