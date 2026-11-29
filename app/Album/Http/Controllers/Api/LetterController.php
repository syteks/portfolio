<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Letters;
use App\Album\Content\Markdown;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LetterController extends ApiController
{
    public function index(Letters $letters): JsonResponse
    {
        $me = $this->me();

        return response()->json(['inbox' => $letters->inbox($me['id']), 'outbox' => $letters->outbox($me['id']), 'prompts' => $letters->prompts()]);
    }

    public function store(Request $request, Letters $letters): JsonResponse
    {
        $other = $this->other();

        abort_if($other === null, 422, 'There is nobody to send it to yet.');

        $data = $this->validated($request);
        $id = $letters->save(null, $this->me()['id'], $other['id'], $data['title'], $data['body'], self::cleanDate($data['unlocks_on'] ?? null));
        $this->changed();

        return response()->json(['id' => $id], 201);
    }

    public function update(Request $request, Letters $letters, string $letter): JsonResponse
    {
        $found = $letters->find($letter);

        abort_if($found === null, 404);
        abort_unless(Permissions::canEditLetter($this->me(), $found), 403);

        $data = $this->validated($request);
        $letters->save($letter, $found['from'], $found['to'], $data['title'], $data['body'], self::cleanDate($data['unlocks_on'] ?? null));
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function destroy(Letters $letters, string $letter): JsonResponse
    {
        $found = $letters->find($letter);

        abort_if($found === null, 404);
        abort_unless(Permissions::canEditLetter($this->me(), $found), 403);

        $letters->delete($letter);
        $this->changed();

        return response()->json(['ok' => true]);
    }

    public function open(Letters $letters, string $letter): JsonResponse
    {
        $found = $letters->find($letter);

        // Hide letters meant for someone else entirely.
        abort_if($found === null || ! Permissions::canOpenLetter($this->me(), $found), 404);

        if ($letters->isLocked($found)) {
            return response()->json(['message' => 'Not yet ♥', 'unlocks_on' => $found['unlocks_on']], 423);
        }

        $openedAt = $found['opened_at'] ?? null;
        if ($openedAt === null) {
            $openedAt = $letters->markOpened($found);
            $this->changed();
        }

        return response()->json([
            'title' => $found['title'] ?? '',
            'html' => Markdown::render($found['body'] ?? ''),
            'opened_at' => $openedAt,
        ]);
    }

    public function addPrompt(Request $request, Letters $letters): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:120']]);
        $letters->addPrompt($this->me()['id'], trim($data['text']));

        return response()->json(['prompts' => $letters->prompts()], 201);
    }

    public function deletePrompt(Letters $letters, string $prompt): JsonResponse
    {
        $found = $letters->findPrompt($prompt);

        abort_if($found === null, 404);
        abort_unless($found['by'] === $this->me()['id'], 403);

        $letters->deletePrompt($prompt);

        return response()->json(['prompts' => $letters->prompts()]);
    }

    /** @return array{title: string, body: string, unlocks_on: ?string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:20000'],
            'unlocks_on' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ]);
    }
}
