<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Profile extends Model
{
    use HasTranslations;

    protected $guarded = [];

    public array $translatable = ['bio', 'roles'];

    protected function casts(): array
    {
        return [
            'experience_since' => 'integer',
            'avatar_interval' => 'integer',
        ];
    }
}
