<?php

namespace Tests\Feature\Album;

use App\Album\Content\AnswerMatcher;

class BoardTest extends AlbumTestCase
{
    public function test_matcher_accepts_key_words_accents_and_typos(): void
    {
        $m = new AnswerMatcher;

        $cases = [
            ['arvi medellin', ['Parque Arví in Medellín'], 'correct'],
            ['arvi', ['Parque Arví in Medellín'], 'close'],
            ['parque arvi medellin', ['Parque Arví in Medellín'], 'correct'],
            ['PARQUE ARVÍ, Medellín!', ['Parque Arví in Medellín'], 'correct'],
            ['el parque arvi en medellin', ['Parque Arví in Medellín'], 'correct'],
            ['sushii', ['Sushi'], 'correct'],
            ['icecream', ['Ice cream'], 'correct'],
            ['ice cream', ['icecream'], 'correct'],
            ['perros', ['Perro'], 'correct'],
            ['two', ['2'], 'correct'],
            ['tres', ['3'], 'correct'],
            ['4', ['3'], 'wrong'],
            ['pizza', ['Sarmale'], 'wrong'],
            ['cabbage rolls', ['Sarmale', 'Cabbage rolls'], 'correct'],
            ['pizza sushi tacos sarmale burgers', ['Sarmale'], 'close'],
            ['the beach', ['The beach in Cartagena'], 'close'],
            ['', ['Sushi'], 'wrong'],
            ['cat', ['car'], 'wrong'],
            ['gata', ['Gato'], 'correct'],
            ['flores', ['flor'], 'correct'],
            ['mass', ['mesa'], 'wrong'],
            ['bass', ['base'], 'wrong'],
            ['ross', ['rosa'], 'wrong'],
            ['march 15', ['March 14'], 'close'],
            ['15 de febrero', ['14 de febrero'], 'close'],
            ['14 febrero', ['14 de febrero'], 'correct'],
            ['route 67', ['Route 66'], 'close'],
            ['pizza sushi tacos sarmale', ['Sarmale'], 'close'],
            ['sarmale with polenta', ['Sarmale'], 'correct'],
            ['red roses', ['roses'], 'correct'],
        ];

        foreach ($cases as [$given, $accepted, $expected]) {
            $this->assertSame($expected, $m->grade($given, $accepted), "\"{$given}\" vs ".json_encode($accepted));
        }
    }

    public function test_a_game_moves_forward_passes_turns_and_hides_answers(): void
    {
        $this->as($this->owner)->postJson($this->api('/board/questions'), ['question' => 'Favourite food?', 'answers' => ['Sarmale', 'cabbage rolls']])->assertCreated();
        $this->as($this->owner)->postJson($this->api('/board/questions'), ['question' => 'Where did we meet?', 'answers' => ['Parque Arví in Medellín']])->assertCreated();
        $this->as($this->owner)->postJson($this->api('/board/questions'), ['question' => 'Empty', 'answers' => ['  ']])->assertStatus(422);
        $this->as($this->partner)->postJson($this->api('/board/questions'), ['question' => 'My city?', 'answers' => ['Medellín']])->assertCreated();

        // The partner starts the first game and never sees the answer before playing.
        $board = $this->as($this->partner)->getJson($this->api('/board'))->assertOk()
            ->assertJsonPath('game.turn', $this->partner['id'])
            ->assertJsonPath('question.question', 'Favourite food?')
            ->assertJsonCount(1, 'mine');
        $this->assertArrayNotHasKey('answers', $board->json('question'));
        $this->assertStringNotContainsString('Sarmale', $board->getContent());

        $q1 = $board->json('question.id');
        $this->as($this->owner)->postJson($this->api('/board/answer'), ['question' => $q1, 'answer' => 'x'])->assertStatus(409);
        $this->as($this->partner)->postJson($this->api('/board/answer'), ['answer' => 'x'])->assertStatus(422);

        // Right: +1 and the same player goes again.
        $this->as($this->partner)->postJson($this->api('/board/answer'), ['question' => $q1, 'answer' => 'cabbage roll'])
            ->assertOk()->assertJson(['grade' => 'correct', 'position' => 1])
            ->assertJsonPath('game.turn', $this->partner['id']);

        // A replayed / double-sent answer for the same question doesn't move the token again.
        $this->as($this->partner)->postJson($this->api('/board/answer'), ['question' => $q1, 'answer' => 'cabbage roll'])->assertStatus(409);
        $q2 = $this->as($this->partner)->getJson($this->api('/board'))->assertJsonPath("game.positions.{$this->partner['id']}", 1)->json('question.id');

        // Close counts as wrong and passes the turn; the author can accept it.
        $this->as($this->partner)->postJson($this->api('/board/answer'), ['question' => $q2, 'answer' => 'arvi'])
            ->assertOk()->assertJson(['grade' => 'close', 'position' => 1])
            ->assertJsonPath('game.turn', $this->owner['id']);

        $moves = $this->as($this->owner)->getJson($this->api('/board'))->json('moves');
        $close = collect($moves)->firstWhere('grade', 'close');
        $this->assertTrue($close['can_overrule']);

        $this->as($this->partner)->postJson($this->api("/board/moves/{$close['id']}/accept"))->assertStatus(409);
        $this->as($this->owner)->postJson($this->api("/board/moves/{$close['id']}/accept"))->assertOk()
            ->assertJsonPath("game.positions.{$this->partner['id']}", 2)
            ->assertJsonPath('game.turn', $this->owner['id']);
        $this->as($this->owner)->postJson($this->api("/board/moves/{$close['id']}/accept"))->assertStatus(409);

        // Owner's turn, wrong answer: back to the partner, who has no questions left.
        $q3 = $this->as($this->owner)->getJson($this->api('/board'))->json('question.id');
        $this->as($this->owner)->postJson($this->api('/board/answer'), ['question' => $q3, 'answer' => 'Toronto'])
            ->assertOk()->assertJson(['grade' => 'wrong'])->assertJsonPath('game.turn', $this->partner['id']);
        $this->as($this->partner)->getJson($this->api('/board'))->assertJsonPath('question', null)->assertJsonPath('left_for_me', 0);
        $this->as($this->partner)->postJson($this->api('/board/answer'), ['question' => $q1, 'answer' => 'x'])->assertStatus(409);

        $ownerQuestion = $this->as($this->owner)->getJson($this->api('/board'))->json('mine.0.id');
        $this->as($this->partner)->deleteJson($this->api("/board/questions/{$ownerQuestion}"))->assertForbidden();
        $this->as($this->owner)->deleteJson($this->api("/board/questions/{$ownerQuestion}"))->assertOk()->assertJsonCount(1, 'mine');
        $this->as($this->owner)->postJson($this->api('/board/new'))->assertStatus(409);
    }
}
