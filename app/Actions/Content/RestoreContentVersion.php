<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Models\ContentVersion;
use App\Services\ContentSnapshot;

/**
 * Rolls the entire portfolio back to a stored version. The restore is itself a
 * content change, so it is recorded as a new version (rollbacks are reversible).
 */
class RestoreContentVersion
{
    public function __construct(
        private readonly ContentSnapshot $snapshot,
        private readonly PersistContentChange $persist,
    ) {
    }

    public function run(ContentVersion $version): void
    {
        $this->persist->run(
            "Restored version #{$version->id}",
            fn () => $this->snapshot->restore($version->payload),
        );
    }
}
