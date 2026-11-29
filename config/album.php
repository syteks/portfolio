<?php

return [

    // Secret URL segment; routes are only registered when it is 12–64 chars of [A-Za-z0-9_-].
    'path' => env('ALBUM_PATH'),

    // Y-m-d; fallback until it's set in the admin settings.
    'together_since' => env('ALBUM_TOGETHER_SINCE'),

    'storage_path' => env('ALBUM_STORAGE_PATH', storage_path('app/album')),

    'store' => [
        // "file" (local dev) or "firestore" (Cloud Run)
        'driver' => env('ALBUM_STORE', 'file'),
        'firestore' => [
            'project' => env('ALBUM_FIRESTORE_PROJECT'),
            'database' => env('ALBUM_FIRESTORE_DATABASE', '(default)'),
            // Collection name prefix, e.g. "album_" to keep these apart from other data.
            'prefix' => env('ALBUM_FIRESTORE_PREFIX', 'album_'),
        ],
    ],

    'photo_max_edge' => 2560,

    'thumb_max_edge' => 900,

];
