<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'owner@portfolio.test',
            'password' => Hash::make('secret-password'),
        ]);
    }

    public function test_admin_api_is_closed_to_guests(): void
    {
        $this->getJson('/api/admin/content')->assertUnauthorized();
        $this->getJson('/api/admin/versions')->assertUnauthorized();
        $this->postJson('/api/admin/journey-steps', [])->assertUnauthorized();
    }

    public function test_valid_credentials_start_a_session(): void
    {
        $this->admin();

        $this->postJson('/admin/login', [
            'email' => 'owner@portfolio.test',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonPath('email', 'owner@portfolio.test');

        $this->assertAuthenticated();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->admin();

        $this->postJson('/admin/login', [
            'email' => 'owner@portfolio.test',
            'password' => 'wrong',
        ])->assertStatus(422);

        $this->assertGuest();
    }

    public function test_authenticated_admin_can_read_content(): void
    {
        $this->actingAs($this->admin());

        $this->getJson('/api/admin/content')
            ->assertOk()
            ->assertJsonStructure(['profile', 'resources']);
    }
}
