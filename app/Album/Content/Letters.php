<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Users;
use Carbon\CarbonImmutable;

/** letters/{id}: from, to, title, body (markdown), unlocks_on (Y-m-d|null), opened_at, created_at, updated_at */
final class Letters
{
    public function __construct(private readonly AlbumStore $store, private readonly Users $users) {}

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $letters = [];

        foreach ($this->store->list('letters') as $id => $letter) {
            $letters[$id] = ['id' => $id] + $letter;
        }

        uasort($letters, fn ($a, $b) => strcmp($a['created_at'] ?? '', $b['created_at'] ?? ''));

        return $letters;
    }

    public function find(mixed $id): ?array
    {
        return is_string($id) ? ($this->all()[$id] ?? null) : null;
    }

    /** Letters waiting for $uid — never includes the body. */
    public function inbox(string $uid): array
    {
        return array_values(array_map(fn (array $l) => [
            'id' => $l['id'],
            'title' => $l['title'] ?? '',
            'from' => $l['from'] ?? null,
            'unlocks_on' => $l['unlocks_on'] ?? null,
            'locked' => $this->isLocked($l),
            'opened_at' => $l['opened_at'] ?? null,
        ], array_filter($this->all(), fn ($l) => ($l['to'] ?? null) === $uid)));
    }

    /** Letters $uid wrote, with bodies (they're the author). */
    public function outbox(string $uid): array
    {
        return array_values(array_map(fn (array $l) => [
            'id' => $l['id'],
            'title' => $l['title'] ?? '',
            'body' => $l['body'] ?? '',
            'to' => $l['to'] ?? null,
            'unlocks_on' => $l['unlocks_on'] ?? null,
            'opened_at' => $l['opened_at'] ?? null,
            'created_at' => $l['created_at'] ?? null,
        ], array_filter($this->all(), fn ($l) => ($l['from'] ?? null) === $uid)));
    }

    public function save(?string $id, string $from, string $to, string $title, string $body, ?string $unlocksOn): string
    {
        $id ??= bin2hex(random_bytes(8));
        $now = now()->toIso8601ZuluString();
        $existing = $this->find($id);

        $this->store->put('letters', $id, [
            'from' => $from,
            'to' => $to,
            'title' => $title,
            'body' => $body,
            'unlocks_on' => $unlocksOn,
            'created_at' => $existing['created_at'] ?? $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    public function delete(string $id): void
    {
        $this->store->delete('letters', $id);
    }

    public function markOpened(array $letter): string
    {
        $at = now()->toIso8601ZuluString();
        $this->store->put('letters', $letter['id'], ['opened_at' => $at]);

        return $at;
    }

    /** Shared "Open when…" title ideas you two saved (prompts/{id}: text, by, created_at). */
    public function prompts(): array
    {
        $prompts = [];

        foreach ($this->store->list('prompts') as $id => $prompt) {
            $prompts[] = ['id' => $id, 'text' => (string) ($prompt['text'] ?? ''), 'by' => $prompt['by'] ?? null, 'created_at' => $prompt['created_at'] ?? ''];
        }

        usort($prompts, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));

        return $prompts;
    }

    public function addPrompt(string $uid, string $text): void
    {
        foreach ($this->prompts() as $prompt) {
            if (mb_strtolower($prompt['text']) === mb_strtolower($text)) {
                return;
            }
        }

        $this->store->put('prompts', bin2hex(random_bytes(8)), ['text' => $text, 'by' => $uid, 'created_at' => now()->toIso8601ZuluString()]);
    }

    public function findPrompt(mixed $id): ?array
    {
        foreach ($this->prompts() as $prompt) {
            if ($prompt['id'] === $id) {
                return $prompt;
            }
        }

        return null;
    }

    public function deletePrompt(string $id): void
    {
        $this->store->delete('prompts', $id);
    }

    /** Locked until midnight of unlocks_on in the recipient's timezone. */
    public function isLocked(array $letter): bool
    {
        $unlocksOn = $letter['unlocks_on'] ?? null;

        if (! is_string($unlocksOn) || $unlocksOn === '') {
            return false;
        }

        $timezone = Users::timezone($this->users->find($letter['to'] ?? null)['timezone'] ?? 'UTC');

        return CarbonImmutable::now($timezone)->toDateString() < $unlocksOn;
    }
}
