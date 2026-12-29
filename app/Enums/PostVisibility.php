<?php

namespace App\Enums;

enum PostVisibility: string
{
    case Public = 'public';
    case Followers = 'followers';

    public function label(): string
    {
        return $this === self::Followers ? 'Pengikut saja' : 'Publik';
    }
}
