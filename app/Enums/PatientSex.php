<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PatientSex: string implements HasLabel
{
    case Male = 'M';
    case Female = 'F';

    public function getLabel(): string
    {
        return match ($this) {
            self::Male => 'Masculino',
            self::Female => 'Femenino',
        };
    }
}
