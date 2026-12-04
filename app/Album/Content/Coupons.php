<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;

/** coupons/{id}: from, to, title, description, emoji, created_at, scratched_at, redeemed_at */
final class Coupons
{
    public function __construct(private readonly AlbumStore $store) {}

    public function find(mixed $id): ?array
    {
        if (! is_string($id) || ! ($doc = $this->store->get('coupons', $id))) {
            return null;
        }

        return ['id' => $id] + $doc;
    }

    /** @return array{received: list<array>, given: list<array>} */
    public function forUser(string $uid): array
    {
        $received = $given = [];

        foreach ($this->store->list('coupons') as $id => $coupon) {
            $coupon = ['id' => $id] + $coupon;

            if (($coupon['to'] ?? null) === $uid) {
                // Unscratched coupons keep their surprise: only the emoji travels to the browser.
                $received[] = empty($coupon['scratched_at'])
                    ? array_intersect_key($coupon, array_flip(['id', 'emoji', 'created_at']))
                    : $coupon;
            } elseif (($coupon['from'] ?? null) === $uid) {
                $given[] = $coupon;
            }
        }

        $byDate = fn ($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        usort($received, $byDate);
        usort($given, $byDate);

        return ['received' => $received, 'given' => $given];
    }

    public function create(string $from, string $to, string $title, ?string $description, string $emoji): void
    {
        $this->store->put('coupons', bin2hex(random_bytes(8)), [
            'from' => $from,
            'to' => $to,
            'title' => $title,
            'description' => $description,
            'emoji' => $emoji,
            'created_at' => now()->toIso8601ZuluString(),
        ]);
    }

    public function scratch(array $coupon): array
    {
        if (empty($coupon['scratched_at'])) {
            $coupon['scratched_at'] = now()->toIso8601ZuluString();
            $this->store->put('coupons', $coupon['id'], ['scratched_at' => $coupon['scratched_at']]);
        }

        return $coupon;
    }

    public function redeem(array $coupon): void
    {
        $this->store->put('coupons', $coupon['id'], [
            'scratched_at' => $coupon['scratched_at'] ?? now()->toIso8601ZuluString(),
            'redeemed_at' => now()->toIso8601ZuluString(),
        ]);
    }

    public function delete(string $id): void
    {
        $this->store->delete('coupons', $id);
    }
}
