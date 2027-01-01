<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DocumentType: int implements HasLabel
{
    case Dpi = 1;
    case Passport = 2;
    case Other = 3;

    public function getLabel(): string
    {
        return match ($this) {
            self::Dpi => 'DPI / CUI',
            self::Passport => 'Pasaporte',
            self::Other => 'Otro documento',
        };
    }
}
