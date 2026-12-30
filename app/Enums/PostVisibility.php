<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PostVisibility: string implements HasLabel
{
    case Public = 'public';
    case Followers = 'followers';

    public function label(): string
    {
        return $this === self::Followers ? 'Pengikut saja' : 'Publik';
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
