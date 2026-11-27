<?php

namespace App\Enums;

enum ProductType: string
{
    case Medication = 'medicamento';
    case Vaccine = 'vacuna';
    case Supply = 'insumo';
    case Retail = 'venta';

    public function label(): string
    {
        return match ($this) {
            self::Medication => 'Medicamento',
            self::Vaccine => 'Vacuna',
            self::Supply => 'Insumo',
            self::Retail => 'Producto de venta',
        };
    }

    /**
     * Tipos que se pueden aplicar en el carnet de vacunación.
     *
     * @return list<self>
     */
    public static function applicable(): array
    {
        return [self::Vaccine, self::Medication];
    }
}
