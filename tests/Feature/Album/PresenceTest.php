<?php

namespace Tests\Feature\Album;

class PresenceTest extends AlbumTestCase
{
    public function test_each_person_sees_when_the_other_is_here(): void
    {
        $this->as($this->partner)->getJson($this->api('/live'))->assertJsonMissingPath("presence.{$this->owner['id']}");

        $this->as($this->owner)->postJson($this->api('/live'), ['where' => 'album'])->assertOk();

        $this->as($this->partner)->postJson($this->api('/live'), ['where' => 'home'])
            ->assertJsonPath("presence.{$this->owner['id']}.online", true)
            ->assertJsonPath("presence.{$this->owner['id']}.where", 'album')
            ->assertJsonPath("presence.{$this->partner['id']}.online", true);

        // No heartbeat for a while → "last seen".
        $this->travel(2)->minutes();
        $this->as($this->partner)->getJson($this->api('/live'))->assertJsonPath("presence.{$this->owner['id']}.online", false);
    }

    public function test_leaving_shows_last_seen_immediately(): void
    {
        $this->as($this->owner)->postJson($this->api('/live'), ['where' => 'home']);
        $this->as($this->owner)->postJson($this->api('/presence/leave'))->assertOk();

        $this->as($this->partner)->getJson($this->api('/live'))
            ->assertJsonPath("presence.{$this->owner['id']}.online", false)
            ->assertJsonPath("presence.{$this->owner['id']}.at", now()->toIso8601ZuluString());
    }

    public function test_heartbeats_are_cheap_and_never_count_as_changes(): void
    {
        $version = $this->as($this->owner)->getJson($this->api('/live'))->json('version');

        $this->as($this->owner)->postJson($this->api('/live'), ['where' => 'home']);
        $first = $this->as($this->owner)->getJson($this->api('/live'))->json("presence.{$this->owner['id']}.at");

        $this->travel(20)->seconds();
        $this->as($this->owner)->postJson($this->api('/live'), ['where' => 'home']);
        $this->assertSame($first, $this->as($this->owner)->getJson($this->api('/live'))->json("presence.{$this->owner['id']}.at"));

        // Moving to another page is written straight away.
        $this->as($this->owner)->postJson($this->api('/live'), ['where' => 'quiz']);
        $this->as($this->owner)->getJson($this->api('/live'))->assertJsonPath("presence.{$this->owner['id']}.where", 'quiz');

        $this->assertSame($version, $this->as($this->owner)->getJson($this->api('/live'))->json('version'));
    }

    public function test_where_only_accepts_known_places(): void
    {
        $this->as($this->owner)->postJson($this->api('/live'), ['where' => '<img src=x onerror=alert(1)>'])
            ->assertJsonPath("presence.{$this->owner['id']}.where", 'home');
        $this->flushSession();
        $this->app->forgetScopedInstances();
        $this->postJson($this->api('/live'), ['where' => 'home'])->assertNotFound();
    }
}
