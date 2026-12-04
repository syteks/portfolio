<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;

/**
 * help/{id}: title, note, by (who needs help), due (Y-m-d|null), helper (uid|null),
 * done_at, done_by, created_at. Flow: open → helping (the other person took it) → done.
 */
final class HelpList
{
    /** Done items stay visible this many days, as a little record of help given. */
    public const KEEP_DONE_DAYS = 30;

    public function __construct(private readonly AlbumStore $store) {}

    /** @return list<array<string, mixed>> open first (by due date), then done (newest first) */
    public function all(): array
    {
        $cutoff = now()->subDays(self::KEEP_DONE_DAYS)->toIso8601ZuluString();
        $items = [];

        foreach ($this->store->list('help') as $id => $item) {
            if (! empty($item['done_at']) && $item['done_at'] < $cutoff) {
                continue;
            }
            $items[] = ['id' => $id] + $item;
        }

        usort($items, fn ($a, $b) => [! empty($a['done_at']), $a['due'] ?? '9999', $b['done_at'] ?? '', $a['created_at'] ?? '']
            <=> [! empty($b['done_at']), $b['due'] ?? '9999', $a['done_at'] ?? '', $b['created_at'] ?? '']);

        return $items;
    }

    /** @return list<array<string, mixed>> */
    public function open(): array
    {
        return array_values(array_filter($this->all(), fn ($i) => empty($i['done_at'])));
    }

    public function find(mixed $id): ?array
    {
        if (! is_string($id) || ! ($doc = $this->store->get('help', $id))) {
            return null;
        }

        return ['id' => $id] + $doc;
    }

    public function add(string $uid, string $title, ?string $note, ?string $due): void
    {
        $this->store->put('help', bin2hex(random_bytes(8)), [
            'title' => $title,
            'note' => $note,
            'due' => $due,
            'by' => $uid,
            'helper' => null,
            'done_at' => null,
            'done_by' => null,
            'created_at' => now()->toIso8601ZuluString(),
        ]);
    }

    public function update(string $id, string $title, ?string $note, ?string $due): void
    {
        $this->store->put('help', $id, ['title' => $title, 'note' => $note, 'due' => $due]);
    }

    public function setHelper(string $id, ?string $uid): void
    {
        $this->store->put('help', $id, ['helper' => $uid]);
    }

    public function complete(string $id, string $uid): void
    {
        $this->store->put('help', $id, ['done_at' => now()->toIso8601ZuluString(), 'done_by' => $uid]);
    }

    public function reopen(string $id): void
    {
        $this->store->put('help', $id, ['done_at' => null, 'done_by' => null]);
    }

    public function delete(string $id): void
    {
        $this->store->delete('help', $id);
    }
}
