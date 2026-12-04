<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Timeline;
use App\Album\Users;
use Carbon\CarbonImmutable;

/**
 * calendar/{id}: title, kind, date (Y-m-d), end (Y-m-d|null, for trips), time (H:i|null),
 * tz (author's timezone, for time), repeat (none|weekly|monthly|yearly), until (Y-m-d|null),
 * important (bool), note, added_by, created_at, updated_at.
 * Birthdays, the anniversary and help-list due dates are added on the fly, read-only.
 */
final class Calendar
{
    public const KINDS = ['together', 'date', 'call', 'trip', 'moment', 'plan'];

    public const REPEATS = ['none', 'weekly', 'monthly', 'yearly'];

    /** Longest multi-day entry, in days. */
    public const MAX_SPAN = 60;

    public function __construct(
        private readonly AlbumStore $store,
        private readonly Users $users,
        private readonly Timeline $timeline,
        private readonly HelpList $help,
    ) {}

    public function find(mixed $id): ?array
    {
        if (! is_string($id) || ! ($doc = $this->store->get('calendar', $id))) {
            return null;
        }

        return ['id' => $id] + $doc;
    }

    /** @param array{title: string, kind: string, date: string, end: ?string, time: ?string, repeat: string, until: ?string, important: bool, note: ?string} $fields */
    public function save(?string $id, string $uid, string $tz, array $fields): string
    {
        $id ??= bin2hex(random_bytes(8));
        $now = now()->toIso8601ZuluString();

        $this->store->put('calendar', $id, [
            'title' => $fields['title'],
            'kind' => $fields['kind'],
            'date' => $fields['date'],
            'end' => $fields['end'] ?: null,
            'time' => $fields['time'] ?: null,
            'tz' => $fields['time'] ? $tz : null,
            'repeat' => $fields['repeat'],
            'until' => $fields['repeat'] !== 'none' ? $fields['until'] : null,
            'important' => $fields['important'],
            'note' => $fields['note'] ?: null,
            'updated_at' => $now,
        ] + ($this->find($id) === null ? ['added_by' => $uid, 'created_at' => $now] : []));

        return $id;
    }

    public function delete(string $id): void
    {
        $this->store->delete('calendar', $id);
    }

    /**
     * Entries overlapping [$from, $to], stored and derived, sorted by date.
     *
     * @return list<array<string, mixed>>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $events = [];

        foreach ($this->store->list('calendar') as $id => $e) {
            foreach ($this->occurrences($e, $from, $to) as $date) {
                $events[] = $this->present(['id' => $id] + $e, $date);
            }
        }

        foreach ($this->derived($from, $to) as $event) {
            $events[] = $event;
        }

        usort($events, fn ($a, $b) => [$a['date'], $a['starts_at'] ?? '', $a['title']] <=> [$b['date'], $b['starts_at'] ?? '', $b['title']]);

        return $events;
    }

    /** @return list<array<string, mixed>> the next few entries from today */
    public function upcoming(CarbonImmutable $today, int $limit = 6): array
    {
        $events = array_values(array_filter($this->between($today, $today->addYear()), fn ($e) => ($e['end'] ?? $e['date']) >= $today->toDateString()));

        // A weekly call shouldn't crowd out everything else: show each series once.
        $seen = [];
        $events = array_values(array_filter($events, function ($e) use (&$seen) {
            return ! isset($seen[$e['id']]) && ($seen[$e['id']] = true);
        }));

        return array_slice($events, 0, $limit);
    }

    /**
     * Start dates of $e that overlap [$from, $to]. Repeats keep the same length (for trips);
     * a monthly 31st or yearly Feb 29 lands on the month's last day.
     *
     * @return list<string>
     */
    private function occurrences(array $e, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($e['date'] ?? ''))) {
            return [];
        }

        $first = CarbonImmutable::parse($e['date']);
        $days = isset($e['end']) && $e['end'] ? (int) $first->diffInDays(CarbonImmutable::parse($e['end'])) : 0;
        $repeat = in_array($e['repeat'] ?? null, self::REPEATS, true) ? $e['repeat'] : 'none';
        $last = min($to->toDateString(), (string) ($e['until'] ?? '9999-12-31'));
        $earliest = $from->subDays($days)->toDateString();

        if ($repeat === 'none') {
            return $first->toDateString() <= $last && $first->toDateString() >= $earliest ? [$first->toDateString()] : [];
        }

        $dates = [];
        // Start near the window instead of walking from the first date, so old repeats stay cheap.
        $n = match ($repeat) {
            'weekly' => max(0, intdiv((int) $first->diffInDays(CarbonImmutable::parse($earliest), false), 7)),
            'monthly' => max(0, ($from->year - $first->year) * 12 + $from->month - $first->month - 2),
            default => max(0, $from->year - $first->year - 1),
        };

        for ($guard = 0; $guard < 120; $guard++, $n++) {
            $date = match ($repeat) {
                'weekly' => $first->addWeeks($n),
                'monthly' => $first->addMonthsNoOverflow($n),
                default => $first->addYearsNoOverflow($n),
            };
            $ymd = $date->toDateString();
            if ($ymd > $last) {
                break;
            }
            if ($ymd >= $earliest) {
                $dates[] = $ymd;
            }
        }

        return $dates;
    }

    private function present(array $e, string $date): array
    {
        $first = (string) $e['date'];
        $end = null;
        if (! empty($e['end'])) {
            $end = CarbonImmutable::parse($date)->addDays((int) CarbonImmutable::parse($first)->diffInDays(CarbonImmutable::parse($e['end'])))->toDateString();
        }

        $startsAt = null;
        if (! empty($e['time']) && ! empty($e['tz'])) {
            $startsAt = CarbonImmutable::parse($date.' '.$e['time'], $e['tz'])->utc()->toIso8601ZuluString();
        }

        return [
            'id' => $e['id'],
            'title' => (string) ($e['title'] ?? ''),
            'kind' => in_array($e['kind'] ?? null, self::KINDS, true) ? $e['kind'] : 'moment',
            'date' => $date,
            'end' => $end,
            'time' => $e['time'] ?? null,
            'starts_at' => $startsAt,
            'repeat' => in_array($e['repeat'] ?? null, self::REPEATS, true) ? $e['repeat'] : 'none',
            'until' => $e['until'] ?? null,
            'important' => (bool) ($e['important'] ?? false),
            // What the edit form starts from: the series, not this occurrence.
            'first_date' => $first,
            'first_end' => $e['end'] ?? null,
            'note' => $e['note'] ?? null,
            'added_by' => $e['added_by'] ?? null,
            'auto' => false,
        ];
    }

    /** Birthdays, anniversaries and help due dates inside the range. */
    private function derived(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $events = [];
        $yearly = [];

        foreach ($this->users->all() as $user) {
            if (! empty($user['birthday'])) {
                $yearly[] = [$user['birthday'], 'birthday', fn (int $years) => ($user['name'] ?? 'Birthday')."'s birthday 🎂"];
            }
        }
        if ($since = $this->timeline->togetherSince()) {
            $yearly[] = [$since->toDateString(), 'anniversary', fn (int $years) => "Our anniversary ♥ · {$years} ".($years === 1 ? 'year' : 'years')];
        }

        foreach ($yearly as [$origin, $kind, $title]) {
            $base = CarbonImmutable::parse($origin);
            for ($year = $from->year; $year <= $to->year; $year++) {
                // Feb 29 falls on Feb 28 in other years.
                $day = $base->setYear($year);
                if ($day->month !== $base->month) {
                    $day = $day->subDay();
                }
                if ($year > $base->year && $day->betweenIncluded($from->startOfDay(), $to->endOfDay())) {
                    $events[] = $this->auto("{$kind}-{$year}-".substr(md5($origin), 0, 6), $kind, $day->toDateString(), $title($year - $base->year));
                }
            }
        }

        foreach ($this->help->open() as $item) {
            $due = $item['due'] ?? null;
            if ($due && $due >= $from->toDateString() && $due <= $to->toDateString()) {
                $events[] = $this->auto('help-'.$item['id'], 'help', $due, '🤝 '.$item['title']) + ['added_by' => $item['by'] ?? null];
            }
        }

        return $events;
    }

    private function auto(string $id, string $kind, string $date, string $title): array
    {
        return ['id' => $id, 'title' => $title, 'kind' => $kind, 'date' => $date, 'end' => null, 'time' => null, 'starts_at' => null,
            'repeat' => 'none', 'until' => null, 'important' => in_array($kind, ['birthday', 'anniversary'], true), 'note' => null, 'added_by' => null, 'auto' => true];
    }
}
