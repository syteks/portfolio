<?php

namespace Tests\Feature\Album;

use App\Album\Users;

class CalendarHelpTest extends AlbumTestCase
{
    public function test_calendar_entries_repeats_and_permissions(): void
    {
        // Weekly call at 20:00 Toronto time, starting Monday 2026-11-02.
        $this->as($this->owner)->postJson($this->api('/calendar?month=2026-11'), [
            'title' => 'Video call', 'kind' => 'call', 'date' => '2026-11-02', 'time' => '20:00', 'repeat' => 'weekly',
        ])->assertCreated();
        $this->as($this->owner)->postJson($this->api('/calendar'), ['title' => 'Trip', 'kind' => 'trip', 'date' => '2026-12-20', 'end' => '2027-01-05', 'important' => true])->assertCreated();
        $this->as($this->owner)->postJson($this->api('/calendar'), ['title' => 'x', 'kind' => 'party', 'date' => '2026-12-20'])->assertStatus(422);
        $this->as($this->owner)->postJson($this->api('/calendar'), ['title' => 'x', 'kind' => 'trip', 'date' => '2026-12-20', 'end' => '2026-12-01'])->assertStatus(422);
        $this->as($this->owner)->postJson($this->api('/calendar'), ['title' => 'x', 'kind' => 'trip', 'date' => '2026-01-01', 'end' => '2026-12-01'])->assertStatus(422);

        $dec = $this->as($this->partner)->getJson($this->api('/calendar?month=2026-12'))->assertOk()->json('events');
        $calls = collect($dec)->where('title', 'Video call');
        // Grid shows Nov 24 – Jan 14: every Monday in between.
        $this->assertSame(['2026-11-30', '2026-12-07', '2026-12-14', '2026-12-21', '2026-12-28', '2027-01-04', '2027-01-11'], $calls->pluck('date')->values()->all());
        $this->assertSame('2026-12-08T01:00:00Z', $calls->firstWhere('date', '2026-12-07')['starts_at']);
        $this->assertFalse($calls->first()['can_edit']);

        // A trip that started last month still shows (overlap), and is marked important.
        $jan = $this->as($this->partner)->getJson($this->api('/calendar?month=2027-01'))->json('events');
        $this->assertTrue(collect($jan)->firstWhere('title', 'Trip')['important']);

        $id = $calls->first()['id'];
        $this->as($this->partner)->putJson($this->api("/calendar/{$id}"), ['title' => 'Mine now', 'kind' => 'call', 'date' => '2026-11-02'])->assertForbidden();
        $this->as($this->partner)->deleteJson($this->api("/calendar/{$id}"))->assertForbidden();

        // Repeat until: stops after the 16th.
        $this->as($this->owner)->putJson($this->api("/calendar/{$id}?month=2026-11"), [
            'title' => 'Video call', 'kind' => 'call', 'date' => '2026-11-02', 'time' => '20:00', 'repeat' => 'weekly', 'until' => '2026-11-16',
        ])->assertOk();
        $nov = collect($this->as($this->owner)->getJson($this->api('/calendar?month=2026-11'))->json('events'))->where('title', 'Video call');
        $this->assertSame(['2026-11-02', '2026-11-09', '2026-11-16'], $nov->pluck('date')->values()->all());
    }

    public function test_monthly_and_yearly_repeats_land_on_the_last_day(): void
    {
        $this->as($this->owner)->postJson($this->api('/calendar'), ['title' => 'Monthiversary', 'kind' => 'moment', 'date' => '2026-01-31', 'repeat' => 'monthly'])->assertCreated();
        $feb = collect($this->as($this->owner)->getJson($this->api('/calendar?month=2027-02'))->json('events'))->where('title', 'Monthiversary');
        $this->assertContains('2027-02-28', $feb->pluck('date')->all());
    }

    public function test_birthdays_and_anniversary_show_up_automatically(): void
    {
        app(Users::class)->updateProfile($this->partner['id'], ['birthday' => '2002-01-15']);

        $events = collect($this->as($this->owner)->getJson($this->api('/calendar?month=2027-01'))->json('events'));
        $birthday = $events->firstWhere('kind', 'birthday');
        $this->assertSame('2027-01-15', $birthday['date']);
        $this->assertTrue($birthday['auto']);
        $this->assertFalse($birthday['can_edit']);

        $aug = collect($this->as($this->owner)->getJson($this->api('/calendar?month=2027-08'))->json('events'));
        $this->assertStringContainsString('3 years', $aug->firstWhere('kind', 'anniversary')['title']);
    }

    public function test_help_list_flow_and_permissions(): void
    {
        $this->as($this->partner)->postJson($this->api('/help'), ['title' => 'Find a dentist', 'due' => '2026-12-05'])->assertCreated();
        $item = $this->as($this->owner)->getJson($this->api('/help'))->json('items.0');
        $this->assertTrue($item['can_take']);
        $this->assertFalse($item['can_edit']);

        // The requester can't take their own; the other person can, once.
        $this->as($this->partner)->postJson($this->api("/help/{$item['id']}/take"))->assertForbidden();
        $this->as($this->owner)->postJson($this->api("/help/{$item['id']}/take"))->assertOk()->assertJsonPath('items.0.helper', $this->owner['id']);
        $this->as($this->owner)->postJson($this->api("/help/{$item['id']}/take"))->assertForbidden();
        $this->as($this->owner)->putJson($this->api("/help/{$item['id']}"), ['title' => 'hijack'])->assertForbidden();
        $this->as($this->owner)->deleteJson($this->api("/help/{$item['id']}"))->assertForbidden();

        // Due date shows on the calendar while open.
        $this->assertNotNull(collect($this->as($this->owner)->getJson($this->api('/calendar?month=2026-12'))->json('events'))->firstWhere('kind', 'help'));

        $this->as($this->owner)->postJson($this->api("/help/{$item['id']}/done"))->assertOk()->assertJsonPath('items.0.done_by', $this->owner['id']);
        $this->as($this->owner)->postJson($this->api("/help/{$item['id']}/done"))->assertForbidden();
        $this->as($this->owner)->postJson($this->api("/help/{$item['id']}/reopen"))->assertForbidden();
        $this->as($this->partner)->postJson($this->api("/help/{$item['id']}/reopen"))->assertOk()->assertJsonPath('items.0.done_at', null);

        $this->as($this->partner)->postJson($this->api('/help'), ['title' => ''])->assertStatus(422);
        $this->as($this->owner)->postJson($this->api('/help/0123456789abcdef/take'))->assertNotFound();

        // Done items fall off after a month.
        $this->as($this->partner)->postJson($this->api("/help/{$item['id']}/done"))->assertOk();
        $this->travel(31)->days();
        $this->as($this->partner)->getJson($this->api('/help'))->assertJsonCount(0, 'items');
    }
}
