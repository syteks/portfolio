<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Board;
use App\Album\Content\BoardRuleException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class BoardController extends ApiController
{
    public function index(Board $board): JsonResponse
    {
        return response()->json($board->forUser($this->me()['id']));
    }

    public function store(Request $request, Board $board): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'answers' => ['required', 'array', 'min:1', 'max:5'],
            'answers.*' => ['nullable', 'string', 'max:120'],
        ]);

        $answers = array_values(array_filter(array_map(fn ($a) => trim((string) $a), $data['answers']), fn ($a) => $a !== ''));
        abort_if($answers === [], 422, 'Write the answer.');

        $board->addQuestion($this->me()['id'], trim($data['question']), $answers);
        $this->changed();

        return response()->json($board->forUser($this->me()['id']), 201);
    }

    public function destroy(Board $board, string $question): JsonResponse
    {
        $found = $board->question($question);

        abort_if($found === null, 404);
        abort_unless(($found['about'] ?? null) === $this->me()['id'], 403);

        $board->deleteQuestion($question);
        $this->changed();

        return response()->json($board->forUser($this->me()['id']));
    }

    public function answer(Request $request, Board $board): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'regex:/^[a-f0-9]{16}$/'],
            'answer' => ['required', 'string', 'max:200'],
        ]);

        $result = $this->locked(fn () => $board->answer($this->me()['id'], $data['question'], trim($data['answer'])));
        $this->changed();

        return response()->json($result + $board->forUser($this->me()['id']));
    }

    public function overrule(Board $board, string $move): JsonResponse
    {
        abort_unless(preg_match('/^[a-f0-9]{16}$/', $move), 404);

        $this->locked(fn () => $board->overrule($move, $this->me()['id']));
        $this->changed();

        return response()->json($board->forUser($this->me()['id']));
    }

    public function newGame(Board $board): JsonResponse
    {
        $this->locked(function () use ($board) {
            if (empty($board->game()['winner'])) {
                throw new BoardRuleException('Finish this game first.');
            }
            $board->newGame();
        });
        $this->changed();

        return response()->json($board->forUser($this->me()['id']));
    }

    /** One game write at a time, so a double tap can't move a token twice. */
    private function locked(callable $write): mixed
    {
        try {
            return Cache::lock('album:board', 10)->block(5, $write);
        } catch (LockTimeoutException) {
            abort(409, 'One moment, try again ♥');
        } catch (BoardRuleException $e) {
            abort(409, $e->getMessage());
        }
    }
}
