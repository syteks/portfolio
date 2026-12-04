<?php

namespace App\Album\Content;

use App\Album\AlbumFiles;
use App\Album\Store\AlbumStore;
use App\Album\Timeline;
use App\Album\Users;
use Carbon\CarbonImmutable;

/**
 * Our Christmas postcard tradition: one card per year, made by one of us — a photo of us
 * with a greeting, that we send to family. cards/{year}: year, by, design, format, title,
 * subtitle, signature, photo, created_at, updated_at.
 */
final class Cards
{
    public const DESIGNS = ['classic', 'snow', 'gold', 'pine', 'velitas', 'ready'];

    public const FORMATS = ['portrait', 'landscape'];

    public function __construct(
        private readonly AlbumStore $store,
        private readonly Users $users,
        private readonly AlbumFiles $files,
        private readonly Timeline $timeline,
    ) {}

    public function currentYear(): int
    {
        return CarbonImmutable::now($this->users->partnerTimezone())->year;
    }

    /** From the year we got together up to this year. */
    public function firstYear(): int
    {
        return min($this->timeline->togetherSince()?->year ?? $this->currentYear(), $this->currentYear());
    }

    public function allowedYear(int $year): bool
    {
        return $year >= $this->firstYear() && $year <= $this->currentYear();
    }

    public function find(int $year): ?array
    {
        return $this->store->get('cards', (string) $year);
    }

    /** @return list<array{year: int, card: ?array}> newest first */
    public function forUser(string $uid): array
    {
        $list = [];

        for ($year = $this->currentYear(); $year >= $this->firstYear(); $year--) {
            $card = $this->find($year);
            $list[] = ['year' => $year, 'card' => $card ? $this->present($card, $uid) : null];
        }

        return $list;
    }

    public function present(array $card, string $viewer): array
    {
        return [
            'year' => (int) $card['year'],
            'by' => $card['by'] ?? null,
            'mine' => ($card['by'] ?? null) === $viewer,
            'design' => in_array($card['design'] ?? null, self::DESIGNS, true) ? $card['design'] : 'classic',
            'format' => in_array($card['format'] ?? null, self::FORMATS, true) ? $card['format'] : 'portrait',
            'title' => $card['title'] ?? '',
            'subtitle' => $card['subtitle'] ?? '',
            'signature' => $card['signature'] ?? '',
            'has_photo' => ! empty($card['photo']),
            'updated_at' => $card['updated_at'] ?? null,
        ];
    }

    public function save(int $year, string $by, array $fields): void
    {
        $existing = $this->find($year);
        $now = now()->toIso8601ZuluString();

        $this->store->put('cards', (string) $year, array_intersect_key($fields, array_flip(['design', 'format', 'title', 'subtitle', 'signature'])) + [
            'year' => $year,
            'by' => $by,
            'created_at' => $existing['created_at'] ?? $now,
            'updated_at' => $now,
        ]);
    }

    public function setPhoto(int $year, string $source): bool
    {
        $relative = "cards/$year-".bin2hex(random_bytes(4)).'.jpg';

        if (! $this->files->store($source, $relative)) {
            return false;
        }

        $this->files->thumbnail($relative);
        $this->removePhoto($year);
        $this->store->put('cards', (string) $year, ['photo' => $relative, 'updated_at' => now()->toIso8601ZuluString()]);

        return true;
    }

    public function removePhoto(int $year): void
    {
        $card = $this->find($year);

        if (! empty($card['photo'])) {
            $this->files->delete($card['photo']);
            $this->store->put('cards', (string) $year, ['photo' => null, 'updated_at' => now()->toIso8601ZuluString()]);
        }
    }

    public function delete(int $year): void
    {
        $this->removePhoto($year);
        $this->store->delete('cards', (string) $year);
    }
}
