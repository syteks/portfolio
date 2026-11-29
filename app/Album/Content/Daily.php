<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Users;
use Carbon\CarbonImmutable;

/**
 * One question per day for both. daily/{Y-m-d}: question. answers/{date}_{uid}: text, at.
 * questions/{id}: custom questions (text, by, used_on). The other person's answer is only
 * revealed once you've answered yourself.
 */
final class Daily
{
    public function __construct(private readonly AlbumStore $store, private readonly Users $users) {}

    public function today(): string
    {
        return CarbonImmutable::now($this->users->partnerTimezone())->toDateString();
    }

    /** Fixes the question for a date the first time anyone asks, so later edits can't change it. */
    public function questionFor(string $date): string
    {
        if (is_string($fixed = ($this->store->get('daily', $date)['question'] ?? null))) {
            return $fixed;
        }

        $custom = array_filter($this->customQuestions(), fn ($q) => empty($q['used_on']));

        if ($next = reset($custom)) {
            $question = (string) $next['text'];
            $this->store->put('questions', $next['id'], ['used_on' => $date]);
        } else {
            $bank = require app_path('Album/Data/questions.php');
            $day = intdiv(CarbonImmutable::createFromFormat('!Y-m-d', $date)->getTimestamp(), 86400);
            $question = $bank[$day % count($bank)];
        }

        $this->store->put('daily', $date, ['question' => $question]);

        return $question;
    }

    /** @return array{date: string, question: string, mine: ?array, theirs: ?array, they_answered: bool} */
    public function forUser(string $uid, ?string $otherUid, ?string $date = null): array
    {
        $date ??= $this->today();
        $mine = $this->answer($date, $uid);
        $theirs = $otherUid ? $this->answer($date, $otherUid) : null;

        return [
            'date' => $date,
            'question' => $this->questionFor($date),
            'mine' => $mine,
            'theirs' => $mine !== null ? $theirs : null,
            'they_answered' => $theirs !== null,
        ];
    }

    public function saveAnswer(string $uid, string $text): void
    {
        $date = $this->today();
        $this->questionFor($date);
        $this->store->put('answers', $date.'_'.$uid, ['date' => $date, 'user' => $uid, 'text' => $text, 'at' => now()->toIso8601ZuluString()]);
    }

    /** Past days, newest first; their answer only where you answered too. */
    public function archive(string $uid, ?string $otherUid): array
    {
        $answers = $this->store->list('answers');
        $days = [];

        foreach ($this->store->list('daily') as $date => $doc) {
            $mine = $answers[$date.'_'.$uid] ?? null;
            $theirs = $otherUid ? ($answers[$date.'_'.$otherUid] ?? null) : null;

            if ($mine === null && $theirs === null) {
                continue;
            }

            $days[] = [
                'date' => $date,
                'question' => $doc['question'] ?? '',
                'mine' => $mine,
                'theirs' => $mine !== null ? $theirs : null,
                'they_answered' => $theirs !== null,
            ];
        }

        usort($days, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return $days;
    }

    /** @return list<array{id: string, text: string, by: string, used_on: ?string}> */
    public function customQuestions(): array
    {
        $questions = [];

        foreach ($this->store->list('questions') as $id => $q) {
            $questions[] = ['id' => $id, 'text' => $q['text'] ?? '', 'by' => $q['by'] ?? '', 'used_on' => $q['used_on'] ?? null, 'created_at' => $q['created_at'] ?? ''];
        }

        usort($questions, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));

        return $questions;
    }

    public function addQuestion(string $uid, string $text): void
    {
        $this->store->put('questions', bin2hex(random_bytes(8)), ['text' => $text, 'by' => $uid, 'created_at' => now()->toIso8601ZuluString()]);
    }

    public function findQuestion(mixed $id): ?array
    {
        foreach ($this->customQuestions() as $q) {
            if ($q['id'] === $id) {
                return $q;
            }
        }

        return null;
    }

    public function deleteQuestion(string $id): void
    {
        $this->store->delete('questions', $id);
    }

    private function answer(string $date, string $uid): ?array
    {
        $doc = $this->store->get('answers', $date.'_'.$uid);

        return $doc ? ['text' => (string) ($doc['text'] ?? ''), 'at' => $doc['at'] ?? null] : null;
    }
}
