<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Daily;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DailyController extends ApiController
{
    public function today(Daily $daily): JsonResponse
    {
        return response()->json($daily->forUser($this->me()['id'], $this->other()['id'] ?? null));
    }

    public function answer(Request $request, Daily $daily): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:2000']]);
        $daily->saveAnswer($this->me()['id'], trim($data['text']));
        $this->changed();

        return response()->json($daily->forUser($this->me()['id'], $this->other()['id'] ?? null));
    }

    public function archive(Daily $daily): JsonResponse
    {
        return response()->json(['days' => $daily->archive($this->me()['id'], $this->other()['id'] ?? null)]);
    }

    public function questions(Daily $daily): JsonResponse
    {
        $me = $this->me();

        // Only your own custom questions are listed, so the other's stay a surprise.
        return response()->json(['questions' => array_values(array_filter(
            $daily->customQuestions(),
            fn ($q) => $q['by'] === $me['id'],
        ))]);
    }

    public function addQuestion(Request $request, Daily $daily): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:300']]);
        $daily->addQuestion($this->me()['id'], trim($data['text']));

        return response()->json(['ok' => true], 201);
    }

    public function deleteQuestion(Daily $daily, string $question): JsonResponse
    {
        $found = $daily->findQuestion($question);

        abort_if($found === null, 404);
        abort_unless(Permissions::canDeleteDailyQuestion($this->me(), $found), 403);

        $daily->deleteQuestion($question);

        return response()->json(['ok' => true]);
    }
}
