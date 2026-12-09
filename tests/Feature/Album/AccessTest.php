<?php

namespace Tests\Feature\Album;

use App\Album\Auth;

class AccessTest extends AlbumTestCase
{
    public function test_logged_out_visitors_only_ever_see_the_lock_page(): void
    {
        $this->get($this->base)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('your email')
            ->assertDontSee('__ALBUM__');

        $this->get($this->base.'/year/2')->assertOk()->assertSee('our secret word');
        $this->getJson($this->api('/home'))->assertNotFound();
        $this->get($this->base.'/assets/main-abc.js')->assertNotFound();
        $this->get($this->base.'/photo/0123456789abcdef')->assertNotFound();
    }

    public function test_a_password_change_ends_other_sessions(): void
    {
        $old = ['album.user' => $this->partner['id'], 'album.pw' => Auth::fingerprint($this->partner), 'album.active_at' => now()->getTimestamp()];
        $this->withSession($old)->getJson($this->api('/home'))->assertOk();

        $this->as($this->owner)->putJson($this->api('/users/'.$this->partner['id']), ['password' => 'brand-new-password'])->assertOk();

        $this->app->forgetScopedInstances();
        $this->flushSession();
        $this->withSession($old)->getJson($this->api('/home'))->assertNotFound();
    }

    public function test_the_session_locks_after_an_hour_without_activity(): void
    {
        $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'partner-password']);

        // Background polls alone don't keep it open.
        $this->fresh()->travel(40)->minutes();
        $this->postJson($this->api('/live'), ['where' => 'home'])->assertOk();
        $this->fresh()->travel(21)->minutes();
        $this->postJson($this->api('/live'), ['where' => 'home'])->assertNotFound();
        $this->get($this->base)->assertSee('your email');
    }

    public function test_real_activity_keeps_the_session_open(): void
    {
        $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'partner-password']);

        $this->fresh()->travel(50)->minutes();
        $this->postJson($this->api('/live'), ['where' => 'home', 'active' => true])->assertOk();
        $this->fresh()->travel(50)->minutes();
        $this->getJson($this->api('/board'))->assertOk();
        $this->fresh()->travel(59)->minutes();
        $this->getJson($this->api('/home'))->assertOk();
    }

    public function test_login_with_email_and_password(): void
    {
        $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'wrong'])
            ->assertRedirect($this->base)
            ->assertSessionHasErrors('password');
        $this->post($this->base.'/unlock', ['email' => 'nobody@example.com', 'password' => 'partner-password'])->assertSessionHasErrors('password');

        $this->post($this->base.'/unlock', ['email' => ' HER@example.com ', 'password' => 'partner-password'])
            ->assertRedirect($this->base)
            ->assertSessionHas('album.user', $this->partner['id']);

        $this->get($this->base)
            ->assertOk()
            ->assertSee('__ALBUM__')
            ->assertSee('"justUnlocked":true', false)
            ->assertDontSee('password_hash')
            ->assertDontSee('$2y$', false);

        $this->getJson($this->api('/does-not-exist'))->assertNotFound();
        $this->post($this->base.'/lock')->assertRedirect($this->base);
        $this->getJson($this->api('/home'))->assertNotFound();
    }

    public function test_deep_link_returns_there_after_login(): void
    {
        $this->get($this->base.'/juntos/quiz')->assertSee('our secret word');
        $this->post($this->base.'/unlock', ['email' => 'me@example.com', 'password' => 'owner-password'])
            ->assertRedirect($this->base.'/juntos/quiz');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'nope']);
        }

        $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'partner-password'])->assertStatus(429);
    }

    public function test_login_limit_is_per_visitor_behind_the_proxy(): void
    {
        $proxy = ['REMOTE_ADDR' => '169.254.1.1'];

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables($proxy + ['HTTP_X_FORWARDED_FOR' => '203.0.113.9'])
                ->post($this->base.'/unlock', ['email' => "x{$i}@example.com", 'password' => 'nope']);
        }

        $this->withServerVariables($proxy + ['HTTP_X_FORWARDED_FOR' => '203.0.113.9'])
            ->post($this->base.'/unlock', ['email' => 'y@example.com', 'password' => 'nope'])->assertStatus(429);
        // A spoofed left-hand entry doesn't escape the limit: the proxy appends the real IP last.
        $this->withServerVariables($proxy + ['HTTP_X_FORWARDED_FOR' => '1.2.3.4, 203.0.113.9'])
            ->post($this->base.'/unlock', ['email' => 'z@example.com', 'password' => 'nope'])->assertStatus(429);
        $this->withServerVariables($proxy + ['HTTP_X_FORWARDED_FOR' => '198.51.100.7'])
            ->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'partner-password'])->assertRedirect();
    }

    public function test_forwarded_host_is_ignored(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '169.254.1.1', 'HTTP_X_FORWARDED_HOST' => 'evil.example'])
            ->get($this->base)->assertOk()->assertDontSee('evil.example');
    }

    public function test_owner_only_endpoints(): void
    {
        $this->as($this->partner)->putJson($this->api('/settings'), ['title' => 'x'])->assertForbidden();
        $this->as($this->partner)->getJson($this->api('/users'))->assertForbidden();
        $this->as($this->partner)->putJson($this->api('/users/'.$this->owner['id']), ['password' => 'hijacked-password'])->assertForbidden();

        $this->as($this->owner)->putJson($this->api('/settings'), ['title' => 'Nuestra historia'])->assertOk()->assertJsonPath('title', 'Nuestra historia');
        $this->as($this->owner)->getJson($this->api('/users'))->assertOk()->assertJsonCount(2, 'users')->assertJsonMissingPath('users.0.password_hash');
        $this->as($this->owner)->putJson($this->api('/users/'.$this->partner['id']), ['city' => 'Medellín', 'password' => 'brand-new-password'])->assertOk();

        $this->post($this->base.'/lock');
        $this->post($this->base.'/unlock', ['email' => 'her@example.com', 'password' => 'brand-new-password'])->assertSessionHas('album.user', $this->partner['id']);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $this->as($this->partner)->putJson($this->api('/account/password'), ['current' => 'wrong', 'password' => 'new-secret-word', 'password_confirmation' => 'new-secret-word'])->assertStatus(422);
        $this->as($this->partner)->putJson($this->api('/account/password'), ['current' => 'partner-password', 'password' => 'short', 'password_confirmation' => 'short'])->assertStatus(422);
        $this->as($this->partner)->putJson($this->api('/account/password'), ['current' => 'partner-password', 'password' => 'new-secret-word', 'password_confirmation' => 'new-secret-word'])->assertOk();
        $this->as($this->partner)->putJson($this->api('/account'), ['timezone' => 'Mars/Olympus'])->assertStatus(422);
    }

    public function test_private_assets_are_served_only_after_login(): void
    {
        $dir = resource_path('album/dist/assets');
        $existed = is_dir($dir);
        @mkdir($dir, 0775, true);
        file_put_contents("$dir/test-asset.js", 'console.log(1)');

        try {
            $this->get($this->base.'/assets/test-asset.js')->assertNotFound();
            $this->as($this->partner)->get($this->base.'/assets/test-asset.js')
                ->assertOk()
                ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
                ->assertHeader('Cache-Control', 'immutable, max-age=31536000, private');
            $this->as($this->partner)->get($this->base.'/assets/..%2F..%2F.env')->assertNotFound();
        } finally {
            unlink("$dir/test-asset.js");
            if (! $existed) {
                @rmdir($dir);
            }
        }
    }

    /** A new request: drop the per-request auth/store memo like the real app does. */
    private function fresh(): static
    {
        $this->app->forgetScopedInstances();

        return $this;
    }
}
