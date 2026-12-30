<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ReportReason: string implements HasLabel
{
    case Spam = 'spam';
    case Harassment = 'harassment';
    case Misleading = 'misleading';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam',
            self::Harassment => 'Pelecehan',
            self::Misleading => 'Konten menyesatkan',
            self::Other => 'Lainnya',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
