<?php

namespace App\Support;

class LikePattern
{
    /**
     * Build a "contains" LIKE pattern with the wildcard characters escaped.
     *
     * Queries must use the matching `ESCAPE '!'` clause.
     */
    public static function contains(string $term): string
    {
        $escaped = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $term,
        );

        return '%'.$escaped.'%';
    }
}
