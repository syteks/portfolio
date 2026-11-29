<?php

namespace App\Album\Content;

use Illuminate\Support\Str;

final class Markdown
{
    public static function render(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        return Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
