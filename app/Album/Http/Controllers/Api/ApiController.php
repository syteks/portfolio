<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Auth;
use App\Album\Content\Live;
use App\Album\Users;

/**
 * Laravel caches controller instances on their route, so per-request services
 * (current user, the memoised store) are resolved on use, never in the constructor.
 */
abstract class ApiController
{
    /** @return array<string, mixed> */
    protected function me(): array
    {
        return app(Auth::class)->user();
    }

    protected function other(): ?array
    {
        return $this->accounts()->other($this->me());
    }

    protected function accounts(): Users
    {
        return app(Users::class);
    }

    protected function liveState(): Live
    {
        return app(Live::class);
    }

    /** Tells the other person's open page that something changed. */
    protected function changed(): void
    {
        $this->liveState()->bump();
    }

    protected static function cleanDate(?string $date): ?string
    {
        return $date !== null && $date !== '' ? $date : null;
    }
}
