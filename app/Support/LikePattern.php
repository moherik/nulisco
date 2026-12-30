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
        return '%'.self::escape($term).'%';
    }

    /**
     * Build a "starts with" LIKE pattern with the wildcard characters escaped.
     *
     * Queries must use the matching `ESCAPE '!'` clause.
     */
    public static function startsWith(string $term): string
    {
        return self::escape($term).'%';
    }

    protected static function escape(string $term): string
    {
        return str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $term,
        );
    }
}
