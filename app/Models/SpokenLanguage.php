<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class SpokenLanguage extends Model
{
    use HasTranslations;

    protected $guarded = [];

    public array $translatable = ['label'];
}
