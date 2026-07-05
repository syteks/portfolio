<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\ContentService;
use Illuminate\Support\Facades\Cache;

/**
 * Single source of truth for the cached content document. The portfolio is
 * read-heavy and rarely edited, so the assembled payload is cached indefinitely
 * and only rebuilt when an admin mutation calls flush().
 */
class ContentCache
{
    public const KEY = 'portfolio.content';

    public function __construct(private readonly ContentService $service)
    {
    }

    public function payload(): array
    {
        return Cache::rememberForever(self::KEY, fn (): array => $this->service->payload());
    }

    public function flush(): void
    {
        Cache::forget(self::KEY);
    }
}
