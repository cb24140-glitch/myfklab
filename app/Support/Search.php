<?php

namespace App\Support;

/** Builds LIKE patterns from what a person typed, so % and _ are matched literally. */
final class Search
{
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
