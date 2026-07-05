<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Models\ContentVersion;
use App\Services\ContentSnapshot;
use App\Support\ContentCache;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Wraps every admin content mutation in one place: capture the state *before*
 * the change as a version, run the change in a transaction, then flush the
 * cached public payload so the next visitor sees the update.
 *
 * Snapshotting the pre-change state makes each version an "undo point": restoring
 * the version labelled "Deleted skill #5" brings that skill back. It also means a
 * resource's first-ever change always leaves a restore point that still contains it.
 */
class PersistContentChange
{
    public function __construct(
        private readonly ContentSnapshot $snapshot,
        private readonly ContentCache $cache,
    ) {
    }

    public function run(string $note, Closure $mutation): mixed
    {
        $before = $this->snapshot->capture();

        $result = DB::transaction(function () use ($note, $mutation, $before) {
            $value = $mutation();

            ContentVersion::create([
                'causer_id' => Auth::id(),
                'note' => $note,
                'payload' => $before,
            ]);

            return $value;
        });

        $this->cache->flush();

        return $result;
    }
}
