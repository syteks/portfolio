<?php

namespace Tests\Feature\Album;

use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

class CardsTest extends AlbumTestCase
{
    private function make(array $as, int $year = 2026, array $fields = []): TestResponse
    {
        return $this->as($as)->putJson($this->api("/cards/$year"), $fields + [
            'design' => 'classic', 'format' => 'portrait', 'title' => 'Feliz Navidad', 'subtitle' => 'Merry Christmas', 'signature' => 'Sergiu & Mi amor',
        ]);
    }

    public function test_one_postcard_per_year_from_the_year_we_met(): void
    {
        $this->assertSame([2026, 2025, 2024], array_column($this->as($this->owner)->getJson($this->api('/cards'))->json('years'), 'year'));

        // She made 2024 and 2025; I'm making 2026.
        $this->make($this->partner, 2024, ['design' => 'pine'])->assertOk();
        $this->make($this->partner, 2025, ['design' => 'gold', 'format' => 'landscape'])->assertOk();
        $this->make($this->owner)->assertOk();

        $this->make($this->owner, 2025)->assertForbidden();
        $this->as($this->owner)->deleteJson($this->api('/cards/2024'))->assertForbidden();
        $this->make($this->owner, 2023)->assertStatus(422);
        $this->make($this->owner, 2027)->assertStatus(422);
        $this->make($this->owner, 2026, ['design' => 'disco'])->assertStatus(422);
        $this->make($this->owner, 2026, ['format' => 'round'])->assertStatus(422);

        $years = $this->as($this->owner)->getJson($this->api('/cards'))->json('years');
        $this->assertSame([true, false, false], array_column(array_column($years, 'card'), 'mine'));
        $this->assertSame(['gold', 'landscape'], [$years[1]['card']['design'], $years[1]['card']['format']]);
    }

    public function test_both_of_us_see_the_card_right_away_for_sending_to_family(): void
    {
        $this->make($this->owner, 2026, ['subtitle' => 'Merry Christmas from Montréal & Medellín'])->assertOk();

        $this->as($this->partner)->getJson($this->api('/cards'))
            ->assertJsonPath('years.0.card.subtitle', 'Merry Christmas from Montréal & Medellín')
            ->assertJsonPath('years.0.card.mine', false);
    }

    public function test_card_photo(): void
    {
        $this->make($this->owner)->assertOk();
        $this->as($this->owner)->post($this->api('/cards/2026/photo'), ['photo' => UploadedFile::fake()->createWithContent('us.jpg', self::jpegBytes())])
            ->assertOk()->assertJsonPath('years.0.card.has_photo', true);
        $this->as($this->partner)->post($this->api('/cards/2026/photo'), ['photo' => UploadedFile::fake()->createWithContent('us.jpg', self::jpegBytes())])->assertForbidden();

        $this->as($this->partner)->get($this->base.'/card-photo/2026')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($this->base.'/card-photo/2025')->assertNotFound();

        $this->as($this->owner)->deleteJson($this->api('/cards/2026'))->assertOk()->assertJsonPath('years.0.card', null);
        $this->assertSame([], glob($this->root.'/cards/*.jpg'));
    }
}
