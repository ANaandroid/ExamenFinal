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

    /** Meses hasta el refuerzo (config/vetcare.php → next_dose_months). */
    public function defaultIntervalMonths(): int
    {
        return (int) config("vetcare.next_dose_months.{$this->value}");
    }
}
