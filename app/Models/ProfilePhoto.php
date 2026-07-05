<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProfilePhoto extends Model
{
    protected $guarded = [];

    protected $appends = ['url'];

    /**
     * Public URL for the stored file, resolved through the configured avatar disk
     * (local in dev, GCS in prod) so callers never care where it lives.
     */
    public function getUrlAttribute(): string
    {
        return Storage::disk(config('portfolio.avatar_disk'))->url($this->path);
    }
}
