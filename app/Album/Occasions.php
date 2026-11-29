<?php

namespace App\Album;

use App\Album\Content\Settings;
use Carbon\CarbonImmutable;

/**
 * Today's greeting and background effect, worked out in her timezone:
 * birthdays → anniversary → New Year → Christmas (December) → Valentine's (February) → everyday.
 */
final class Occasions
{
    public const EFFECTS = ['snow', 'hearts', 'confetti', 'petals'];

    public function __construct(
        private readonly Users $users,
        private readonly Settings $settings,
        private readonly Timeline $timeline,
    ) {}

    /** @return array{key: string, greeting: string, effect: string} */
    public function for(array $viewer, ?CarbonImmutable $now = null): array
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone($this->users->partnerTimezone());
        $md = $today->format('m-d');
        $other = $this->users->other($viewer);

        if (self::monthDay($viewer['birthday'] ?? null) === $md) {
            return $this->make('birthday', 'Feliz cumpleaños, '.self::name($viewer).' 🎂', 'confetti');
        }

        if ($other && self::monthDay($other['birthday'] ?? null) === $md) {
            return $this->make('birthday', 'It\'s '.self::name($other).'\'s birthday today 🎂', 'confetti');
        }

        $since = $this->timeline->togetherSince();
        if ($since && $since->format('m-d') === $md && $today->year > $since->year) {
            $years = $today->year - $since->year;

            return $this->make('anniversary', "Happy anniversary, mi amor ♥ · $years ".($years === 1 ? 'year' : 'years'), 'hearts');
        }

        if ($md === '12-31' || ($today->month === 1 && $today->day <= 7)) {
            return $this->make('newyear', 'Feliz año nuevo, mi amor ✨', 'confetti');
        }

        if ($today->month === 12) {
            return $this->make('christmas', 'Merry Christmas, my love 🎄', 'snow');
        }

        if ($today->month === 2) {
            return $this->make('valentine', 'Happy Valentine\'s, mi amor 💘', 'hearts');
        }

        return $this->make('everyday', (string) $this->settings->all()['greeting'], 'petals');
    }

    private function make(string $key, string $greeting, string $effect): array
    {
        return ['key' => $key, 'greeting' => $greeting, 'effect' => $effect];
    }

    private static function monthDay(mixed $date): ?string
    {
        return is_string($date) && preg_match('/^\d{4}-(\d{2}-\d{2})$/', $date, $m) ? $m[1] : null;
    }

    private static function name(array $user): string
    {
        return trim((string) ($user['name'] ?? '')) ?: 'mi amor';
    }
}
