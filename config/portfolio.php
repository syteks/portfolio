<?php

declare(strict_types=1);

return [
    /*
     * Filesystem disk used for uploaded profile photos. `public` (local) in dev;
     * set AVATAR_DISK=gcs in production (Cloud Run) so images persist in Cloud
     * Storage rather than the ephemeral, per-instance container filesystem.
     */
    'avatar_disk' => env('AVATAR_DISK', 'public'),
];
