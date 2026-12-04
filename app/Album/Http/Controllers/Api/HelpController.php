<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\HelpList;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HelpController extends ApiController
{
    public function index(HelpList $help): JsonResponse
    {
        $me = $this->me();

        return response()->json(['items' => array_map(fn (array $i) => [
            'id' => $i['id'],
            'title' => $i['title'] ?? '',
            'note' => $i['note'] ?? null,
            'due' => $i['due'] ?? null,
            'by' => $i['by'] ?? null,
            'helper' => $i['helper'] ?? null,
            'done_at' => $i['done_at'] ?? null,
            'done_by' => $i['done_by'] ?? null,
            'created_at' => $i['created_at'] ?? null,
            'can_edit' => Permissions::canEditHelp($me, $i),
            'can_take' => Permissions::canTakeHelp($me, $i),
            'can_release' => Permissions::canReleaseHelp($me, $i),
            'can_complete' => Permissions::canCompleteHelp($me, $i),
        ], $help->all())]);
    }

    public function store(Request $request, HelpList $help): JsonResponse
    {
        [$title, $note, $due] = $this->fields($request);
        $help->add($this->me()['id'], $title, $note, $due);
        $this->changed();

        return $this->index($help)->setStatusCode(201);
    }

    public function update(Request $request, HelpList $help, string $item): JsonResponse
    {
        $found = $this->authorized($help, $item, 'canEditHelp');
        [$title, $note, $due] = $this->fields($request);
        $help->update($found['id'], $title, $note, $due);

        return $this->done($help);
    }

    public function destroy(HelpList $help, string $item): JsonResponse
    {
        $help->delete($this->authorized($help, $item, 'canEditHelp')['id']);

        return $this->done($help);
    }

    public function take(HelpList $help, string $item): JsonResponse
    {
        $help->setHelper($this->authorized($help, $item, 'canTakeHelp')['id'], $this->me()['id']);

        return $this->done($help);
    }

    public function release(HelpList $help, string $item): JsonResponse
    {
        $help->setHelper($this->authorized($help, $item, 'canReleaseHelp')['id'], null);

        return $this->done($help);
    }

    public function complete(HelpList $help, string $item): JsonResponse
    {
        $help->complete($this->authorized($help, $item, 'canCompleteHelp')['id'], $this->me()['id']);

        return $this->done($help);
    }

    public function reopen(HelpList $help, string $item): JsonResponse
    {
        $found = $this->authorized($help, $item, 'canEditHelp');
        abort_if(empty($found['done_at']), 409, 'It is still open.');
        $help->reopen($found['id']);

        return $this->done($help);
    }

    /** 404 when missing, 403 when this person may not do that. */
    private function authorized(HelpList $help, string $item, string $rule): array
    {
        $found = $help->find($item);

        abort_if($found === null, 404);
        abort_unless(Permissions::{$rule}($this->me(), $found), 403);

        return $found;
    }

    private function done(HelpList $help): JsonResponse
    {
        $this->changed();

        return $this->index($help);
    }

    /** @return array{string, ?string, ?string} */
    private function fields(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500'],
            'due' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ]);

        return [trim($data['title']), isset($data['note']) ? (trim($data['note']) ?: null) : null, $data['due'] ?? null];
    }
}
