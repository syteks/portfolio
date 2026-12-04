<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Users;

/**
 * Turn-based board game. board_questions/{id}: about (author), question, answers (accepted,
 * 1–5), times_asked, created_at. board/game: no, positions {uid: int}, turn, asked [qid], winner, started_at,
 * finished_at. board_moves/{id}: game, player, question, given, grade, overruled, at.
 * A right answer moves you one square and you go again; anything else passes the turn.
 * The author can overrule a wrong/close answer, which gives the square back.
 */
final class Board
{
    public const SQUARES = 20;

    public function __construct(
        private readonly AlbumStore $store,
        private readonly Users $users,
        private readonly AnswerMatcher $matcher,
    ) {}

    /** @return array<string, array<string, mixed>> */
    public function questions(): array
    {
        $questions = [];

        foreach ($this->store->list('board_questions') as $id => $q) {
            $questions[$id] = ['id' => $id] + $q;
        }

        uasort($questions, fn ($a, $b) => strcmp($a['created_at'] ?? '', $b['created_at'] ?? ''));

        return $questions;
    }

    public function question(mixed $id): ?array
    {
        return is_string($id) ? ($this->questions()[$id] ?? null) : null;
    }

    /** @param list<string> $answers */
    public function addQuestion(string $uid, string $question, array $answers): void
    {
        $this->store->put('board_questions', bin2hex(random_bytes(8)), [
            'about' => $uid,
            'question' => $question,
            'answers' => array_values($answers),
            'created_at' => now()->toIso8601ZuluString(),
        ]);
    }

    public function deleteQuestion(string $id): void
    {
        $this->store->delete('board_questions', $id);
    }

    /** The saved game, or an unsaved first game until someone makes a move. */
    public function game(): array
    {
        return $this->store->get('board', 'game') ?? $this->freshGame(null);
    }

    public function newGame(): array
    {
        $game = $this->freshGame($this->store->get('board', 'game'));
        $this->store->put('board', 'game', $game);

        return $game;
    }

    /** Whoever lost the last game goes first; the very first game starts with the partner. */
    private function freshGame(?array $previous): array
    {
        $players = array_keys($this->users->all());
        $first = null;

        if ($previous && ! empty($previous['winner'])) {
            $first = current(array_filter($players, fn ($uid) => $uid !== $previous['winner'])) ?: null;
        }
        $first ??= current(array_filter($players, fn ($uid) => ($this->users->find($uid)['role'] ?? '') === 'partner')) ?: ($players[0] ?? null);

        return [
            'no' => (int) ($previous['no'] ?? 0) + 1,
            'positions' => array_fill_keys($players, 0),
            'turn' => $first,
            'asked' => [],
            'winner' => null,
            'started_at' => now()->toIso8601ZuluString(),
            'finished_at' => null,
        ];
    }

    /**
     * The next question for $uid among the other person's not asked yet this game:
     * least asked across games first (so a new game doesn't replay answers already seen), then oldest.
     */
    public function nextQuestionFor(string $uid, ?array $game = null): ?array
    {
        $asked = (array) (($game ?? $this->game())['asked'] ?? []);
        $candidates = array_filter($this->questions(), fn ($q) => ($q['about'] ?? null) !== $uid && ! in_array($q['id'], $asked, true));
        usort($candidates, fn ($a, $b) => (int) ($a['times_asked'] ?? 0) <=> (int) ($b['times_asked'] ?? 0));

        return $candidates[0] ?? null;
    }

    /**
     * $questionId must be the question the player was shown: a replayed or double-sent
     * answer finds it already asked and is refused.
     *
     * @return array{grade: string, answers: list<string>, position: int, winner: ?string}
     */
    public function answer(string $uid, string $questionId, string $given): array
    {
        $game = $this->game();

        if (! empty($game['winner'])) {
            throw new BoardRuleException('This game is over.');
        }
        if (($game['turn'] ?? null) !== $uid) {
            throw new BoardRuleException('Not your turn.');
        }

        $question = $this->nextQuestionFor($uid, $game) ?? throw new BoardRuleException('No questions left to ask you.');
        if ($question['id'] !== $questionId) {
            throw new BoardRuleException('That question was already answered.');
        }
        $answers = array_values((array) ($question['answers'] ?? []));
        $grade = $this->matcher->grade($given, $answers);
        $right = $grade === AnswerMatcher::CORRECT;

        $positions = (array) ($game['positions'] ?? []);
        $positions[$uid] = (int) ($positions[$uid] ?? 0) + ($right ? 1 : 0);
        $winner = $positions[$uid] >= self::SQUARES ? $uid : null;

        $this->store->put('board_moves', bin2hex(random_bytes(8)), [
            'game' => (int) $game['no'],
            'player' => $uid,
            'question' => $question['id'],
            'given' => $given,
            'grade' => $grade,
            'overruled' => false,
            'at' => now()->toIso8601ZuluString(),
        ]);

        $this->store->increment('board_questions', $question['id'], 'times_asked');
        // Whole document: the first move also saves a game that only existed as a default.
        $this->store->put('board', 'game', [
            'positions' => $positions,
            'turn' => $winner ? null : ($right ? $uid : $this->otherPlayer($uid)),
            'asked' => [...(array) ($game['asked'] ?? []), $question['id']],
            'winner' => $winner,
            'finished_at' => $winner ? now()->toIso8601ZuluString() : null,
        ] + $game);

        return ['grade' => $grade, 'answers' => $answers, 'position' => $positions[$uid], 'winner' => $winner];
    }

    /** The question's author accepts an answer the matcher rejected: +1 square, the turn stays where it is. */
    public function overrule(string $moveId, string $authorUid): void
    {
        $move = $this->store->get('board_moves', $moveId);
        $game = $this->game();
        $question = $this->question($move['question'] ?? null);

        if ($move === null || (int) $move['game'] !== (int) $game['no'] || $question === null
            || ($question['about'] ?? null) !== $authorUid || $move['grade'] === AnswerMatcher::CORRECT || $move['overruled']) {
            throw new BoardRuleException('That answer can\'t be accepted.');
        }
        if (! empty($game['winner'])) {
            throw new BoardRuleException('This game is over.');
        }

        $player = $move['player'];
        $positions = (array) ($game['positions'] ?? []);
        $positions[$player] = (int) ($positions[$player] ?? 0) + 1;
        $winner = $positions[$player] >= self::SQUARES ? $player : null;

        $this->store->put('board_moves', $moveId, ['overruled' => true]);
        $this->store->put('board', 'game', [
            'positions' => $positions,
            'winner' => $winner,
            'turn' => $winner ? null : $game['turn'],
            'finished_at' => $winner ? now()->toIso8601ZuluString() : null,
        ] + $game);
    }

    /** Everything the page needs, without leaking answers to questions $uid still has to play. */
    public function forUser(string $uid): array
    {
        $game = $this->game();
        $questions = $this->questions();
        $next = ($game['turn'] ?? null) === $uid ? $this->nextQuestionFor($uid, $game) : null;

        $moves = [];
        foreach ($this->store->list('board_moves') as $id => $m) {
            if ((int) ($m['game'] ?? 0) !== (int) $game['no']) {
                continue;
            }
            $q = $questions[$m['question']] ?? null;
            $moves[] = [
                'id' => $id,
                'player' => $m['player'],
                'question' => $q['question'] ?? '(deleted question)',
                'answers' => array_values((array) ($q['answers'] ?? [])),
                'given' => $m['given'],
                'grade' => $m['grade'],
                'overruled' => (bool) $m['overruled'],
                'can_overrule' => $q !== null && ($q['about'] ?? null) === $uid && $m['grade'] !== AnswerMatcher::CORRECT && ! $m['overruled'] && empty($game['winner']),
                'at' => $m['at'],
            ];
        }
        usort($moves, fn ($a, $b) => strcmp($b['at'], $a['at']));

        $mine = array_values(array_map(fn ($q) => [
            'id' => $q['id'],
            'question' => $q['question'],
            'answers' => array_values((array) ($q['answers'] ?? [])),
            'asked' => in_array($q['id'], (array) ($game['asked'] ?? []), true),
        ], array_filter($questions, fn ($q) => ($q['about'] ?? null) === $uid)));

        $waiting = count(array_filter($questions, fn ($q) => ($q['about'] ?? null) !== $uid && ! in_array($q['id'], (array) ($game['asked'] ?? []), true)));

        return [
            'squares' => self::SQUARES,
            'game' => [
                'no' => (int) $game['no'],
                'positions' => (object) (array) ($game['positions'] ?? []),
                'turn' => $game['turn'] ?? null,
                'winner' => $game['winner'] ?? null,
            ],
            'question' => $next ? ['id' => $next['id'], 'question' => $next['question'], 'words' => $this->wordHint($next)] : null,
            'left_for_me' => $waiting,
            'mine' => $mine,
            'moves' => $moves,
            'suggestions' => $this->suggestions($uid),
        ];
    }

    public function isMyTurn(string $uid): bool
    {
        $game = $this->game();

        return ($game['turn'] ?? null) === $uid && empty($game['winner']) && $this->nextQuestionFor($uid, $game) !== null;
    }

    /** @return list<string> Suggestions $uid hasn't used yet. */
    private function suggestions(string $uid): array
    {
        $used = array_map(fn ($q) => mb_strtolower($q['question']), array_filter($this->questions(), fn ($q) => ($q['about'] ?? null) === $uid));

        return array_values(array_filter(require app_path('Album/Data/board-questions.php'), fn ($s) => ! in_array(mb_strtolower($s), $used, true)));
    }

    /** How many words the main answer has, as a small hint ("2 words"). */
    private function wordHint(array $question): int
    {
        $first = (string) (((array) ($question['answers'] ?? []))[0] ?? '');

        return count(preg_split('/\s+/u', trim($first), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    private function otherPlayer(string $uid): ?string
    {
        foreach (array_keys($this->users->all()) as $candidate) {
            if ($candidate !== $uid) {
                return $candidate;
            }
        }

        return $uid;
    }
}
