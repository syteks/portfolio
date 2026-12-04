<?php

namespace App\Album;

use App\Album\Content\Settings;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

/** Relationship years: album 1 = the first twelve months after together_since. */
final class Timeline
{
    private const ORDINALS = ['one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
        'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];

    public function __construct(private readonly Settings $settings) {}

    public function togetherSince(): ?CarbonImmutable
    {
        $since = $this->settings->all()['together_since'];

        try {
            return is_string($since) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $since)
                ? CarbonImmutable::createFromFormat('!Y-m-d', $since)
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function albumFor(DateTimeInterface $date): int
    {
        $since = $this->togetherSince();

        if ($since === null) {
            return 1;
        }

        $date = CarbonImmutable::instance($date)->startOfDay();

        return $date->lessThan($since) ? 1 : (int) $since->diffInYears($date) + 1;
    }

    public function current(): int
    {
        return $this->albumFor(CarbonImmutable::now());
    }

    /** @return array{from: ?string, to: ?string, current: bool} */
    public function range(int $album): array
    {
        $since = $this->togetherSince();

        if ($since === null) {
            return ['from' => null, 'to' => null, 'current' => $album === 1];
        }

        $from = $since->addYears($album - 1);
        $to = $since->addYears($album)->subDay();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'current' => CarbonImmutable::today()->betweenIncluded($from, $to),
        ];
    }

    public static function label(int $album): string
    {
        return 'Year '.(self::ORDINALS[$album - 1] ?? (string) $album);
    }
}
