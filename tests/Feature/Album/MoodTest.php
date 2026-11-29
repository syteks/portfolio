<?php

namespace Tests\Feature\Album;

use Carbon\CarbonImmutable;

class MoodTest extends AlbumTestCase
{
    public function test_each_person_sets_a_mood_for_today(): void
    {
        $version = $this->as($this->owner)->getJson($this->api('/live'))->json('version');

        $this->as($this->partner)->putJson($this->api('/mood'), ['mood' => 'missing', 'note' => '  Counting the days  '])
            ->assertOk()
            ->assertJsonPath("moods.{$this->partner['id']}.mood", 'missing')
            ->assertJsonPath("moods.{$this->partner['id']}.note", 'Counting the days');
        $this->as($this->owner)->putJson($this->api('/mood'), ['mood' => 'tired'])->assertOk();

        $live = $this->as($this->owner)->getJson($this->api('/live'))->json();
        $this->assertSame(['missing', 'tired'], [$live['moods'][$this->partner['id']]['mood'], $live['moods'][$this->owner['id']]['mood']]);
        $this->assertSame($version, $live['version']);

        $this->as($this->partner)->putJson($this->api('/mood'), ['mood' => null])->assertOk()->assertJsonMissingPath("moods.{$this->partner['id']}");
    }

    public function test_moods_reset_at_midnight_in_her_timezone(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 23:30', 'America/Bogota'));
        $this->as($this->partner)->putJson($this->api('/mood'), ['mood' => 'happy']);

        $this->travelTo(CarbonImmutable::parse('2026-11-29 23:59', 'America/Bogota'));
        $this->as($this->owner)->getJson($this->api('/live'))->assertJsonPath("moods.{$this->partner['id']}.mood", 'happy');

        $this->travelTo(CarbonImmutable::parse('2026-11-30 00:01', 'America/Bogota'));
        $this->as($this->owner)->getJson($this->api('/live'))->assertJsonMissingPath("moods.{$this->partner['id']}");
    }

    public function test_only_known_moods_and_short_notes(): void
    {
        $this->as($this->partner)->putJson($this->api('/mood'), ['mood' => '<script>'])->assertStatus(422);
        $this->as($this->partner)->putJson($this->api('/mood'), ['mood' => 'happy', 'note' => str_repeat('x', 81)])->assertStatus(422);
    }
}
