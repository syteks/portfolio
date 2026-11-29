<?php

namespace Tests\Feature\Album;

use App\Album\Occasions;
use App\Album\Users;
use Carbon\CarbonImmutable;

class OccasionsTest extends AlbumTestCase
{
    private function on(string $date, ?array $viewer = null): array
    {
        $users = app(Users::class);
        $users->updateProfile($this->partner['id'], ['birthday' => '1999-01-15']);
        $users->updateProfile($this->owner['id'], ['birthday' => '1996-06-02']);
        $this->app->forgetScopedInstances();

        $viewer = app(Users::class)->find(($viewer ?? $this->partner)['id']);

        return app(Occasions::class)->for($viewer, CarbonImmutable::parse($date, 'America/Bogota'));
    }

    public function test_the_greeting_follows_the_calendar(): void
    {
        $this->assertSame(['christmas', 'snow'], array_values(array_intersect_key($this->on('2026-12-24 20:00'), array_flip(['key', 'effect']))));
        $this->assertSame('newyear', $this->on('2026-12-31 10:00')['key']);
        $this->assertSame('newyear', $this->on('2027-01-03 10:00')['key']);
        $this->assertSame(['valentine', 'hearts'], [$this->on('2027-02-14 09:00')['key'], $this->on('2027-02-02 09:00')['effect']]);
        $day = $this->on('2027-03-10 12:00');
        $this->assertSame(['everyday', 'petals', 'Hola, mi amor ♥'], [$day['key'], $day['effect'], $day['greeting']]);
    }

    public function test_her_birthday_on_the_15th_of_january_in_medellin_time(): void
    {
        $this->assertSame('Feliz cumpleaños, Mi amor 🎂', $this->on('2027-01-15 08:00')['greeting']);
        $this->assertSame('confetti', $this->on('2027-01-15 08:00')['effect']);
        $this->assertSame("It's Mi amor's birthday today 🎂", $this->on('2027-01-15 08:00', $this->owner)['greeting']);
        $this->assertSame('everyday', $this->on('2027-01-14 23:30')['key']);

        // 04:30 UTC on the 15th is still the 14th in Medellín.
        $this->assertSame('everyday', app(Occasions::class)->for(app(Users::class)->find($this->partner['id']), CarbonImmutable::parse('2027-01-15 04:30', 'UTC'))['key']);
    }

    public function test_anniversary_and_his_birthday(): void
    {
        $this->assertSame('Happy anniversary, mi amor ♥ · 2 years', $this->on('2026-08-18 12:00')['greeting']);
        $this->assertSame('Feliz cumpleaños, Sergiu 🎂', $this->on('2027-06-02 12:00', $this->owner)['greeting']);
    }

    public function test_birthday_is_saved_from_the_account_page_and_shown_in_the_app(): void
    {
        $this->as($this->partner)->putJson($this->api('/account'), ['birthday' => '1999-01-15'])->assertOk()->assertJsonPath('birthday', '1999-01-15');
        $this->as($this->partner)->putJson($this->api('/account'), ['birthday' => '2999-01-15'])->assertStatus(422);

        $this->travelTo(CarbonImmutable::parse('2027-01-15 12:00', 'America/Bogota'));
        $this->as($this->partner)->getJson($this->api('/home'))->assertJsonPath('occasion.key', 'birthday');
    }
}
