<?php

namespace App\Album\Content;

use Illuminate\Support\Str;

/**
 * Grades a typed answer against the accepted ones: accents, case, punctuation and filler
 * words (en/es/ro) don't matter, small typos are forgiven, and multi-word answers only need
 * their key words (two thirds of them for 3+). "close" = at least a third; the board game counts it as wrong.
 */
final class AnswerMatcher
{
    public const CORRECT = 'correct';

    public const CLOSE = 'close';

    public const WRONG = 'wrong';

    /** Extra guessed words allowed per answer key word (capped), so listing guesses doesn't pay off. */
    private const MAX_EXTRA_WORDS = 3;

    private const STOPWORDS = [
        'a', 'an', 'the', 'and', 'or', 'of', 'to', 'in', 'on', 'at', 'for', 'with', 'my', 'your', 'our', 'his', 'her', 'its',
        'is', 'are', 'was', 'it', 'i', 'you', 'we', 'me', 'that', 'this', 'by', 'from', 'be', 'some',
        'el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'y', 'o', 'de', 'del', 'al', 'en', 'con', 'por', 'para',
        'mi', 'mis', 'tu', 'tus', 'su', 'sus', 'que', 'es', 'era', 'lo', 'le', 'se',
        'si', 'sau', 'cu', 'pe', 'din', 'la', 'meu', 'mea', 'ta', 'tau', 'este', 'e', 'o', 'niste',
    ];

    private const NUMBERS = [
        'zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9', 'ten' => '10',
        'cero' => '0', 'uno' => '1', 'dos' => '2', 'tres' => '3', 'cuatro' => '4', 'cinco' => '5', 'seis' => '6', 'siete' => '7', 'ocho' => '8', 'nueve' => '9', 'diez' => '10',
        'unu' => '1', 'doi' => '2', 'trei' => '3', 'patru' => '4', 'cinci' => '5', 'sapte' => '7', 'opt' => '8', 'noua' => '9', 'zece' => '10',
    ];

    /** @param list<string> $accepted */
    public function grade(string $given, array $accepted): string
    {
        $best = self::WRONG;

        foreach ($accepted as $answer) {
            $grade = $this->gradeOne($given, $answer);

            if ($grade === self::CORRECT) {
                return self::CORRECT;
            }
            if ($grade === self::CLOSE) {
                $best = self::CLOSE;
            }
        }

        return $best;
    }

    private function gradeOne(string $given, string $answer): string
    {
        $guess = $this->keyWords($given);
        $keys = $this->keyWords($answer);

        if ($guess === [] || $keys === []) {
            return self::WRONG;
        }

        // "icecream" vs "ice cream", "new york" vs "newyork"
        if ($this->similar(implode('', $this->words($given)), implode('', $this->words($answer)))
            || $this->similar(implode('', $guess), implode('', $keys))) {
            return self::CORRECT;
        }

        $matched = 0;
        $used = [];
        foreach ($keys as $key) {
            foreach ($guess as $i => $word) {
                if (! isset($used[$i]) && $this->similar($word, $key)) {
                    $used[$i] = true;
                    $matched++;

                    break;
                }
            }
        }

        $extra = count($guess) - $matched;

        // Long answers (3+ key words) only need two thirds: "arvi medellin" for "Parque Arví in Medellín".
        $needed = count($keys) >= 3 ? (int) ceil(count($keys) * 2 / 3) : count($keys);

        if ($matched >= $needed) {
            return $extra > min(count($keys), self::MAX_EXTRA_WORDS) ? self::CLOSE : self::CORRECT;
        }

        return $matched > 0 && $matched * 3 >= count($keys) ? self::CLOSE : self::WRONG;
    }

    /** @return list<string> */
    private function keyWords(string $text): array
    {
        $words = $this->words($text);
        $keys = array_values(array_filter($words, fn (string $w) => ! in_array($w, self::STOPWORDS, true)));

        return $keys !== [] ? $keys : $words;
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        $ascii = strtolower(Str::ascii($text));
        $words = preg_split('/[^a-z0-9]+/', $ascii, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(fn (string $w) => self::NUMBERS[$w] ?? $w, $words);
    }

    private function similar(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        // Numbers and dates must be exact: "march 14" is not "march 15".
        $len = min(strlen($a), strlen($b));
        if ($len < 4 || preg_match('/\d/', $a.$b)) {
            return false;
        }

        if (self::sameStem($a, $b)) {
            return true;
        }

        // Typos only on longer words; at 4 letters one edit is usually another word (base/bass).
        return $len >= 5 && levenshtein($a, $b) <= ($len >= 8 ? 2 : 1);
    }

    /** One plural suffix (perro~perros, flor~flores) or an a/o gender swap (gato~gata). */
    private static function sameStem(string $a, string $b): bool
    {
        foreach ([[$a, $b], [$b, $a]] as [$short, $long]) {
            if ($long === $short.'s' || $long === $short.'es') {
                return true;
            }
        }

        return strlen($a) === strlen($b)
            && substr($a, 0, -1) === substr($b, 0, -1)
            && in_array(substr($a, -1).substr($b, -1), ['ao', 'oa'], true);
    }
}
