<?php

namespace Tests\Feature\Album;

use App\Album\Timeline;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

class ContentTest extends AlbumTestCase
{
    public function test_relationship_years(): void
    {
        $timeline = app(Timeline::class);

        $this->assertSame(1, $timeline->albumFor(CarbonImmutable::parse('2024-08-18')));
        $this->assertSame(1, $timeline->albumFor(CarbonImmutable::parse('2025-08-17')));
        $this->assertSame(2, $timeline->albumFor(CarbonImmutable::parse('2025-08-18')));
        $this->assertSame(3, $timeline->current());
        $this->assertSame('2026-08-17', $timeline->range(2)['to']);

        $this->as($this->partner)->getJson($this->api('/home'))
            ->assertOk()
            ->assertJsonCount(3, 'albums')
            ->assertJsonPath('albums.2.label', 'Year three')
            ->assertJsonPath('albums.2.current', true);
    }

    public function test_upload_strips_metadata_and_respects_ownership(): void
    {
        $id = $this->as($this->partner)->post($this->api('/albums/2/photos'), ['photo' => self::jpegWithExif(), 'caption' => 'Us ♥'])
            ->assertCreated()
            ->json('id');

        $stored = glob($this->root.'/year-2/*.jpg');
        $this->assertCount(1, $stored);
        $bytes = file_get_contents($stored[0]);
        $this->assertStringNotContainsString('GPSINFO-SECRET', $bytes);
        $this->assertStringNotContainsString("\xFF\xE1", $bytes);

        $this->as($this->owner)->getJson($this->api('/albums/2'))
            ->assertJsonPath('photos.0.caption', 'Us ♥')
            ->assertJsonPath('photos.0.uploaded_by', $this->partner['id']);
        $this->as($this->owner)->get($this->base."/photo/$id?thumb=1")->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $mine = $this->as($this->owner)->post($this->api('/albums/2/photos'), ['photo' => UploadedFile::fake()->createWithContent('a.jpg', self::jpegBytes())])->json('id');
        $this->as($this->partner)->deleteJson($this->api("/photos/$mine"))->assertForbidden();
        $this->as($this->owner)->deleteJson($this->api("/photos/$id"))->assertOk();
        $this->assertCount(1, glob($this->root.'/year-2/*.jpg'));
    }

    public function test_bad_uploads_are_rejected(): void
    {
        $this->as($this->partner)->post($this->api('/albums/2/photos'), ['photo' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->as($this->partner)->post($this->api('/albums/2/photos'), ['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->as($this->partner)->post($this->api('/albums/99/photos'), ['photo' => self::jpegWithExif()], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame([], glob($this->root.'/year-*/*'));
    }

    public function test_notes_are_per_person_and_captions_reorder_cover(): void
    {
        $this->as($this->partner)->putJson($this->api('/albums/1/note'), ['body' => 'Te amo **mucho**'])->assertOk();
        $this->as($this->owner)->putJson($this->api('/albums/1/note'), ['body' => 'Love you <script>x</script>'])->assertOk();

        $notes = collect($this->as($this->owner)->getJson($this->api('/albums/1'))->json('notes'))->keyBy('user');
        $this->assertStringContainsString('<strong>mucho</strong>', $notes[$this->partner['id']]['html']);
        $this->assertNull($notes[$this->partner['id']]['body']);
        $this->assertStringNotContainsString('<script>', $notes[$this->owner['id']]['html']);

        $a = $this->as($this->owner)->post($this->api('/albums/1/photos'), ['photo' => UploadedFile::fake()->createWithContent('a.jpg', self::jpegBytes())])->json('id');
        $b = $this->as($this->owner)->post($this->api('/albums/1/photos'), ['photo' => UploadedFile::fake()->createWithContent('b.jpg', self::jpegBytes())])->json('id');
        $this->as($this->partner)->postJson($this->api("/photos/$b/move"), ['direction' => -1])->assertOk();
        $this->as($this->partner)->putJson($this->api('/albums/1'), ['cover' => $a, 'title' => 'Year of us'])->assertOk();
        $this->as($this->partner)->putJson($this->api("/photos/$a"), ['caption' => 'First!'])->assertOk();

        $album = $this->as($this->owner)->getJson($this->api('/albums/1'))->json();
        $this->assertSame([$b, $a], array_column($album['photos'], 'id'));
        $this->assertSame($a, $album['cover']);
        $this->assertSame('First!', $album['photos'][1]['caption']);
    }

    public function test_letters_stay_sealed_until_their_day_in_the_recipients_timezone(): void
    {
        $id = $this->as($this->owner)->postJson($this->api('/letters'), ['title' => 'Christmas morning', 'body' => 'Feliz Navidad', 'unlocks_on' => '2026-12-25'])->assertCreated()->json('id');
        $open = $this->as($this->owner)->postJson($this->api('/letters'), ['title' => 'Open when you miss me', 'body' => 'I miss you too'])->json('id');

        $home = $this->as($this->partner)->getJson($this->api('/home'))->assertOk();
        $this->assertStringNotContainsString('Feliz Navidad', $home->getContent());
        $this->assertStringNotContainsString('I miss you too', $home->getContent());

        $this->as($this->owner)->postJson($this->api("/letters/$open/open"))->assertNotFound();
        $this->as($this->partner)->putJson($this->api("/letters/$open"), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->as($this->partner)->postJson($this->api("/letters/$open/open"))->assertOk()->assertJsonPath('title', 'Open when you miss me');
        $this->assertNotNull($this->as($this->owner)->getJson($this->api('/letters'))->json('outbox.1.opened_at'));

        $this->as($this->partner)->postJson($this->api("/letters/$id/open"))->assertStatus(423);
        $this->travelTo(CarbonImmutable::parse('2026-12-25 04:30:00', 'UTC')); // 23:30 in Bogotá
        $this->as($this->partner)->postJson($this->api("/letters/$id/open"))->assertStatus(423);
        $this->travelTo(CarbonImmutable::parse('2026-12-25 05:30:00', 'UTC')); // 00:30 in Bogotá
        $this->as($this->partner)->postJson($this->api("/letters/$id/open"))->assertOk()->assertSee('Feliz Navidad');
    }

    public function test_hearts_countdown_and_live_version(): void
    {
        $v0 = $this->as($this->partner)->getJson($this->api('/live'))->json('version');
        $this->as($this->partner)->postJson($this->api('/hearts'))->assertOk()->assertJsonPath("hearts.{$this->partner['id']}.count", 1);
        $this->as($this->partner)->postJson($this->api('/hearts'))->assertJsonPath("hearts.{$this->partner['id']}.count", 2);
        $this->as($this->owner)->putJson($this->api('/countdown'), ['date' => '2026-12-20', 'label' => 'Bogotá ✈️'])
            ->assertJsonPath('countdown.set_by', $this->owner['id']);

        $live = $this->as($this->partner)->getJson($this->api('/live'))->json();
        $this->assertGreaterThan($v0, $live['version']);
        $this->assertSame('2026-12-20', $live['countdown']['date']);
        $this->as($this->partner)->putJson($this->api('/countdown'), ['date' => 'soon'])->assertStatus(422);
    }

    public function test_shared_open_when_ideas(): void
    {
        $this->as($this->partner)->postJson($this->api('/letter-prompts'), ['text' => 'Open when you land in Medellín'])->assertCreated()->assertJsonCount(1, 'prompts');
        $this->as($this->owner)->postJson($this->api('/letter-prompts'), ['text' => 'open when you land in medellín'])->assertJsonCount(1, 'prompts');

        $prompts = $this->as($this->owner)->getJson($this->api('/letters'))->assertJsonPath('prompts.0.text', 'Open when you land in Medellín')->json('prompts');
        $this->as($this->owner)->deleteJson($this->api('/letter-prompts/'.$prompts[0]['id']))->assertForbidden();
        $this->as($this->partner)->deleteJson($this->api('/letter-prompts/'.$prompts[0]['id']))->assertOk()->assertJsonCount(0, 'prompts');
    }
}
