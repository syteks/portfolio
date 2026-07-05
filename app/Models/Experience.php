<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Experience extends Model
{
    protected $guarded = [];

    public function roles(): HasMany
    {
        return $this->hasMany(ExperienceRole::class)->orderBy('position');
    }

    public function stacks(): HasMany
    {
        return $this->hasMany(ExperienceStack::class)->orderBy('position');
    }
}
