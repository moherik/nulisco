<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class Username
{
    public const PATTERN = '/^[a-z0-9_]{3,20}$/';

    public static function isValidFormat(string $value): bool
    {
        return (bool) preg_match(self::PATTERN, $value);
    }

    public static function isReserved(string $value): bool
    {
        return in_array(strtolower($value), config('nulisco.reserved_usernames', []), true);
    }

    public static function isAvailable(string $value): bool
    {
        return ! self::isReserved($value)
            && ! User::where('username', strtolower($value))->exists();
    }

    /**
     * Generate a unique, valid username from a display name or email.
     */
    public static function generate(?string $name = null, ?string $email = null): string
    {
        $base = $name ? Str::slug($name, '_') : '';

        if ($base === '' && $email) {
            $base = preg_replace('/[^a-z0-9_]+/', '_', strtolower(Str::before($email, '@')));
            $base = trim((string) $base, '_');
        }

        $base = substr($base, 0, 16);

        if (strlen($base) < 3) {
            $base = 'user';
        }

        $candidate = $base;
        $suffix = 1;

        while (! self::isAvailable($candidate)) {
            $suffix++;
            $tail = (string) $suffix;
            $candidate = substr($base, 0, 20 - strlen($tail)).$tail;
        }

        return $candidate;
    }
}
