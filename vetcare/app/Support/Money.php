<?php

namespace App\Support;

/**
 * Montos en céntimos (enteros) para sumar y restar sin errores de redondeo
 * de los números decimales (float).
 */
final class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** Precio unitario × cantidad, en céntimos. */
    public static function lineTotal(string|float $unitPrice, string|float $quantity): int
    {
        return (int) round(self::toCents($unitPrice) * (float) $quantity);
    }
}
