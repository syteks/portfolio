<?php

namespace Tests\Feature\Album;

use Illuminate\Http\UploadedFile;

class ActivitiesTest extends AlbumTestCase
{
    public function test_daily_answers_reveal_only_after_you_answer(): void
    {
        $question = $this->as($this->partner)->getJson($this->api('/daily'))->assertOk()->json('question');
        $this->assertNotSame('', $question);
        $this->assertSame($question, $this->as($this->owner)->getJson($this->api('/daily'))->json('question'));

        $this->as($this->owner)->postJson($this->api('/daily'), ['text' => 'Your laugh'])->assertOk()->assertJsonPath('theirs', null);

        $her = $this->as($this->partner)->getJson($this->api('/daily'))->assertJsonPath('they_answered', true)->assertJsonPath('theirs', null);
        $this->assertStringNotContainsString('Your laugh', $her->getContent());
        $this->assertStringNotContainsString('Your laugh', $this->as($this->partner)->getJson($this->api('/daily/archive'))->getContent());

        $this->as($this->partner)->postJson($this->api('/daily'), ['text' => 'Your hugs'])->assertJsonPath('theirs.text', 'Your laugh');
        $this->as($this->owner)->getJson($this->api('/daily/archive'))->assertJsonPath('days.0.theirs.text', 'Your hugs');
    }

    public function test_custom_daily_questions_go_first_and_stay_private(): void
    {
        $this->as($this->owner)->postJson($this->api('/daily/questions'), ['text' => 'What was the first song you sent me?'])->assertCreated();
        $this->as($this->partner)->getJson($this->api('/daily/questions'))->assertJsonCount(0, 'questions');

        $this->travelTo(now()->addDay());
        $this->as($this->partner)->getJson($this->api('/daily'))->assertJsonPath('question', 'What was the first song you sent me?');
        $this->as($this->owner)->getJson($this->api('/daily/questions'))->assertJsonPath('questions.0.used_on', '2026-11-30');
    }

    public function test_coupons_stay_a_surprise_until_scratched(): void
    {
        $given = $this->as($this->owner)->postJson($this->api('/coupons'), ['title' => 'Breakfast in bed', 'description' => 'Pancakes', 'emoji' => '🥞'])
            ->assertCreated()->json('given.0');

        $list = $this->as($this->partner)->getJson($this->api('/coupons'))->assertJsonCount(1, 'received');
        $this->assertStringNotContainsString('Breakfast in bed', $list->getContent());
        $list->assertJsonPath('received.0.emoji', '🥞');

        $this->as($this->owner)->postJson($this->api("/coupons/{$given['id']}/redeem"))->assertNotFound();
        $this->as($this->partner)->deleteJson($this->api("/coupons/{$given['id']}"))->assertForbidden();

        $this->as($this->partner)->postJson($this->api("/coupons/{$given['id']}/scratch"))->assertOk()->assertJsonPath('title', 'Breakfast in bed');
        $this->as($this->partner)->postJson($this->api("/coupons/{$given['id']}/redeem"))->assertOk()->assertJsonPath('received.0.title', 'Breakfast in bed');
        $this->as($this->partner)->postJson($this->api("/coupons/{$given['id']}/redeem"))->assertStatus(409);
        $this->assertNotNull($this->as($this->owner)->getJson($this->api('/coupons'))->json('given.0.redeemed_at'));
        $this->as($this->owner)->deleteJson($this->api("/coupons/{$given['id']}"))->assertForbidden();
    }

    public function test_bucket_list_with_a_photo_memory(): void
    {
        $item = $this->as($this->partner)->postJson($this->api('/bucket'), ['title' => 'See Salento'])->assertCreated()->json('items.0');
        $this->as($this->owner)->post($this->api("/bucket/{$item['id']}/done"), ['note' => 'Magic', 'photo' => UploadedFile::fake()->createWithContent('s.jpg', self::jpegBytes())])
            ->assertOk()
            ->assertJsonPath('items.0.has_photo', true)
            ->assertJsonPath('items.0.done_by', $this->owner['id']);

        $this->as($this->partner)->get($this->base."/bucket-photo/{$item['id']}")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->as($this->partner)->postJson($this->api("/bucket/{$item['id']}/reopen"))->assertJsonPath('items.0.done_at', null);

        $mine = $this->as($this->owner)->postJson($this->api('/bucket'), ['title' => 'Ice skating'])->json('items');
        $ownerItem = collect($mine)->firstWhere('title', 'Ice skating');
        $this->as($this->partner)->deleteJson($this->api("/bucket/{$ownerItem['id']}"))->assertForbidden();
        $this->as($this->owner)->deleteJson($this->api("/bucket/{$item['id']}"))->assertOk()->assertJsonCount(1, 'items');
    }

    public function test_quiz_never_leaks_the_answer_before_you_play(): void
    {
        $this->as($this->owner)->postJson($this->api('/quiz'), ['question' => 'Favourite food?', 'options' => ['Pizza', 'Sarmale', 'Sushi'], 'correct' => 1])->assertCreated();
        $this->as($this->owner)->postJson($this->api('/quiz'), ['question' => 'Bad', 'options' => ['A', 'B'], 'correct' => 5])->assertStatus(422);

        $play = $this->as($this->partner)->getJson($this->api('/quiz'))->assertJsonCount(1, 'play')->json('play.0');
        $this->assertArrayNotHasKey('correct', $play);

        $this->as($this->owner)->postJson($this->api("/quiz/{$play['id']}/answer"), ['chosen' => 1])->assertNotFound();
        $this->as($this->partner)->postJson($this->api("/quiz/{$play['id']}/answer"), ['chosen' => 7])->assertStatus(422);
        $this->as($this->partner)->postJson($this->api("/quiz/{$play['id']}/answer"), ['chosen' => 0])
            ->assertOk()->assertJson(['was_correct' => false, 'correct' => 1]);
        $this->as($this->partner)->postJson($this->api("/quiz/{$play['id']}/answer"), ['chosen' => 1])->assertStatus(409);

        $this->as($this->partner)->getJson($this->api('/quiz'))->assertJsonCount(0, 'play')->assertJsonPath('played.0.was_correct', false)->assertJsonPath('my_score.total', 1);
        $this->as($this->owner)->getJson($this->api('/quiz'))->assertJsonPath('mine.0.their_answer', 0)->assertJsonPath('their_score.correct', 0);
        $this->as($this->partner)->deleteJson($this->api("/quiz/{$play['id']}"))->assertForbidden();
    }
}
