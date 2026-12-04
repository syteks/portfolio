<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;
use App\Album\Users;
use Carbon\CarbonImmutable;

/**
 * The one small document the page polls: hearts, the next-visit countdown, who is
 * here right now, and a version number that content writes bump (presence doesn't),
 * so clients refetch only when something actually changed.
 */
final class Live
{
    public const PLACES = ['home', 'album', 'daily', 'coupons', 'bucket', 'quiz', 'board', 'calendar', 'help', 'edit'];

    public const MOODS = ['happy', 'loved', 'excited', 'calm', 'missing', 'tired', 'busy', 'stressed', 'sad', 'sick', 'grumpy', 'celebrating'];

    /** Seen within this many seconds counts as "here now". */
    public const ONLINE_SECONDS = 75;

    /** Heartbeats closer together than this aren't written (keeps Firestore writes low). */
    private const TOUCH_SECONDS = 50;

    public function __construct(private readonly AlbumStore $store, private readonly Users $users) {}

    /** "Today" for moods, in her timezone like the daily question. */
    public function today(): string
    {
        return CarbonImmutable::now($this->users->partnerTimezone())->toDateString();
    }

    /** @return array{version: int, hearts: array<string, array{count: int, last_at: ?string}>, countdown: ?array} */
    public function state(): array
    {
        $doc = $this->store->get('state', 'live') ?? [];
        $hearts = [];

        foreach ((array) ($doc['hearts'] ?? []) as $uid => $heart) {
            $hearts[$uid] = ['count' => (int) ($heart['count'] ?? 0), 'last_at' => $heart['last_at'] ?? null];
        }

        $presence = [];
        $now = now()->getTimestamp();

        foreach ((array) ($doc['presence'] ?? []) as $uid => $seen) {
            $at = is_string($seen['at'] ?? null) ? strtotime($seen['at']) : false;
            $presence[$uid] = [
                'at' => $seen['at'] ?? null,
                'where' => $seen['where'] ?? null,
                'online' => $at !== false && ($seen['online'] ?? false) === true && $now - $at <= self::ONLINE_SECONDS,
            ];
        }

        $moods = [];
        foreach ((array) ($doc['moods'] ?? []) as $uid => $mood) {
            if (($mood['date'] ?? null) === $this->today() && in_array($mood['mood'] ?? null, self::MOODS, true)) {
                $moods[$uid] = ['mood' => $mood['mood'], 'note' => $mood['note'] ?? null, 'at' => $mood['at'] ?? null];
            }
        }

        $countdown = $doc['countdown'] ?? null;

        return [
            'version' => (int) ($doc['version'] ?? 0),
            'hearts' => $hearts,
            'presence' => $presence,
            'moods' => $moods,
            'countdown' => is_array($countdown) && ! empty($countdown['date']) ? [
                'date' => (string) $countdown['date'],
                'label' => $countdown['label'] ?? null,
                'set_by' => $countdown['set_by'] ?? null,
            ] : null,
        ];
    }

    /** Heartbeat from an open page. Not a content change, so the version stays put. */
    public function touch(string $uid, string $where): void
    {
        $where = in_array($where, self::PLACES, true) ? $where : 'home';
        $seen = ($this->store->get('state', 'live') ?? [])['presence'][$uid] ?? [];
        $at = is_string($seen['at'] ?? null) ? strtotime($seen['at']) : false;

        if ($at !== false && ($seen['online'] ?? false) === true && ($seen['where'] ?? null) === $where
            && now()->getTimestamp() - $at < self::TOUCH_SECONDS) {
            return;
        }

        $this->store->put('state', 'live', ["presence.$uid" => ['at' => now()->toIso8601ZuluString(), 'where' => $where, 'online' => true]]);
    }

    /** The tab closed: show "last seen" right away instead of after the timeout. */
    public function leave(string $uid): void
    {
        $this->store->put('state', 'live', ["presence.$uid.online" => false, "presence.$uid.at" => now()->toIso8601ZuluString()]);
    }

    /** Today's mood; null clears it. Not a content change, so no version bump. */
    public function setMood(string $uid, ?string $mood, ?string $note): void
    {
        $this->store->put('state', 'live', ["moods.$uid" => $mood === null ? null : [
            'mood' => $mood,
            'note' => $note,
            'date' => $this->today(),
            'at' => now()->toIso8601ZuluString(),
        ]]);
    }

    public function bump(): void
    {
        $this->store->increment('state', 'live', 'version');
    }

    public function heart(string $uid): void
    {
        $this->store->increment('state', 'live', "hearts.$uid.count", ["hearts.$uid.last_at" => now()->toIso8601ZuluString()]);
        $this->bump();
    }

    public function setCountdown(?string $date, ?string $label, string $uid): void
    {
        $this->store->put('state', 'live', ['countdown' => $date === null ? null : [
            'date' => $date,
            'label' => $label,
            'set_by' => $uid,
            'set_at' => now()->toIso8601ZuluString(),
        ]]);
        $this->bump();
    }
}
