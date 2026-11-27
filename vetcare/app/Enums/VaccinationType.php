<?php

namespace App\Enums;

enum VaccinationType: string
{
    case Vaccine = 'vacuna';
    case Deworming = 'desparasitacion';

    public function label(): string
    {
        return match ($this) {
            self::Vaccine => 'Vacuna',
            self::Deworming => 'Desparasitación',
        };
    }
}
