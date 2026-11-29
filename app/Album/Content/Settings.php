<?php

namespace App\Album\Content;

use App\Album\Store\AlbumStore;

/** Site-wide texts and dates, editable by the owner. */
final class Settings
{
    public const DEFAULTS = [
        'greeting' => 'Hola, mi amor ♥',
        'title' => 'Our little story',
        'subtitle' => 'A few of my favourite moments with you, one year at a time.',
        'signature' => 'Forever yours ♥',
        'ending' => 'To all the years still to come',
        'intro' => '',
        'together_since' => null,
    ];

    public function __construct(private readonly AlbumStore $store) {}

    /** @return array<string, ?string> */
    public function all(): array
    {
        $stored = $this->store->get('settings', 'main') ?? [];
        $settings = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
        $settings['together_since'] ??= config('album.together_since');

        return $settings;
    }

    public function update(array $fields): void
    {
        $this->store->put('settings', 'main', array_intersect_key($fields, self::DEFAULTS));
    }
}
