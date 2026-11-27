<?php

namespace App\Enums;

enum PetSex: string
{
    case Male = 'macho';
    case Female = 'hembra';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Macho',
            self::Female => 'Hembra',
        };
    }
}
