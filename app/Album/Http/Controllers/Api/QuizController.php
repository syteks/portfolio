<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Quiz;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class QuizController extends ApiController
{
    public function index(Quiz $quiz): JsonResponse
    {
        return response()->json($quiz->forUser($this->me()['id']));
    }

    public function store(Request $request, Quiz $quiz): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'options' => ['required', 'array', 'min:2', 'max:4'],
            'options.*' => ['required', 'string', 'max:120'],
            'correct' => ['required', 'integer', 'min:0'],
        ]);

        abort_if($data['correct'] >= count($data['options']), 422, 'Pick which answer is right.');

        $quiz->add($this->me()['id'], trim($data['question']), array_map('trim', $data['options']), (int) $data['correct']);
        $this->changed();

        return response()->json($quiz->forUser($this->me()['id']), 201);
    }

    public function destroy(Quiz $quiz, string $question): JsonResponse
    {
        $found = $quiz->find($question);

        abort_if($found === null, 404);
        abort_unless(Permissions::canEditQuizQuestion($this->me(), $found), 403);

        $quiz->delete($question);
        $this->changed();

        return response()->json($quiz->forUser($this->me()['id']));
    }

    public function answer(Request $request, Quiz $quiz, string $question): JsonResponse
    {
        $found = $quiz->find($question);
        $me = $this->me();

        abort_if($found === null || ! Permissions::canAnswerQuizQuestion($me, $found), 404);
        abort_if($quiz->hasAnswered($question, $me['id']), 409, 'You already answered this one.');

        $data = $request->validate(['chosen' => ['required', 'integer', 'min:0', 'max:'.(count((array) ($found['options'] ?? [])) - 1)]]);
        $result = $quiz->answer($found, $me['id'], (int) $data['chosen']);
        $this->changed();

        return response()->json($result);
    }
}
