<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;

/**
 * "How well do you know me?" quiz/{id}: about (author = the person it's about), question,
 * options (2–4), correct (index), created_at. quiz_answers/{qid}_{uid}: chosen, correct, at.
 * The correct index is only ever sent to the author, or to the player after answering.
 */
final class Quiz
{
    public function __construct(private readonly AlbumStore $store) {}

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $questions = [];

        foreach ($this->store->list('quiz') as $id => $q) {
            $questions[$id] = ['id' => $id] + $q;
        }

        uasort($questions, fn ($a, $b) => strcmp($a['created_at'] ?? '', $b['created_at'] ?? ''));

        return $questions;
    }

    public function find(mixed $id): ?array
    {
        return is_string($id) ? ($this->all()[$id] ?? null) : null;
    }

    /** @return array{mine: list<array>, play: list<array>, played: list<array>, my_score: array, their_score: array} */
    public function forUser(string $uid): array
    {
        $answers = $this->store->list('quiz_answers');
        $mine = $play = $played = [];
        $myScore = $theirScore = ['correct' => 0, 'total' => 0];

        foreach ($this->all() as $q) {
            $options = array_values((array) ($q['options'] ?? []));

            if (($q['about'] ?? null) === $uid) {
                // Written by me: show me how the other person did.
                $theirs = null;
                foreach ($answers as $key => $a) {
                    if (str_starts_with($key, $q['id'].'_')) {
                        $theirs = $a;
                    }
                }
                $mine[] = [
                    'id' => $q['id'], 'question' => $q['question'] ?? '', 'options' => $options,
                    'correct' => (int) ($q['correct'] ?? 0),
                    'their_answer' => $theirs ? (int) $theirs['chosen'] : null,
                ];
                if ($theirs) {
                    $theirScore['total']++;
                    $theirScore['correct'] += $theirs['correct'] ? 1 : 0;
                }

                continue;
            }

            $answer = $answers[$q['id'].'_'.$uid] ?? null;

            if ($answer === null) {
                $play[] = ['id' => $q['id'], 'question' => $q['question'] ?? '', 'options' => $options];
            } else {
                $played[] = [
                    'id' => $q['id'], 'question' => $q['question'] ?? '', 'options' => $options,
                    'chosen' => (int) $answer['chosen'], 'correct' => (int) ($q['correct'] ?? 0),
                    'was_correct' => (bool) $answer['correct'],
                ];
                $myScore['total']++;
                $myScore['correct'] += $answer['correct'] ? 1 : 0;
            }
        }

        return ['mine' => $mine, 'play' => $play, 'played' => $played, 'my_score' => $myScore, 'their_score' => $theirScore];
    }

    /** @param list<string> $options */
    public function add(string $uid, string $question, array $options, int $correct): void
    {
        $this->store->put('quiz', bin2hex(random_bytes(8)), [
            'about' => $uid,
            'question' => $question,
            'options' => array_values($options),
            'correct' => $correct,
            'created_at' => now()->toIso8601ZuluString(),
        ]);
    }

    public function delete(string $id): void
    {
        $this->store->delete('quiz', $id);

        foreach (array_keys($this->store->list('quiz_answers')) as $key) {
            if (str_starts_with($key, $id.'_')) {
                $this->store->delete('quiz_answers', $key);
            }
        }
    }

    public function hasAnswered(string $qid, string $uid): bool
    {
        return $this->store->get('quiz_answers', $qid.'_'.$uid) !== null;
    }

    /** @return array{was_correct: bool, correct: int} */
    public function answer(array $question, string $uid, int $chosen): array
    {
        $correct = (int) ($question['correct'] ?? 0);
        $this->store->put('quiz_answers', $question['id'].'_'.$uid, [
            'chosen' => $chosen,
            'correct' => $chosen === $correct,
            'at' => now()->toIso8601ZuluString(),
        ]);

        return ['was_correct' => $chosen === $correct, 'correct' => $correct];
    }
}
