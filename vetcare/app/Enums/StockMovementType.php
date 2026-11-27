<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Entry = 'entrada';
    case Exit = 'salida';
    case Adjustment = 'ajuste';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada',
            self::Exit => 'Salida',
            self::Adjustment => 'Ajuste',
        };
    }

    /**
     * Signo con que se guarda la cantidad. El ajuste lleva el signo que
     * indique el usuario (puede sumar o restar).
     */
    public function signed(float $quantity): float
    {
        return match ($this) {
            self::Entry => abs($quantity),
            self::Exit => -abs($quantity),
            self::Adjustment => $quantity,
        };
    }
}
