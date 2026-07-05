<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Education extends Model
{
    use HasTranslations;

    protected $table = 'educations';

    protected $guarded = [];

    public array $translatable = ['credential', 'period', 'description'];
}
