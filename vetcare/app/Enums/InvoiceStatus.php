<?php

namespace App\Enums;

/**
 * Estado de cobro de un comprobante (se calcula, no se guarda).
 */
enum InvoiceStatus: string
{
    case Pending = 'pendiente';
    case Partial = 'parcial';
    case Paid = 'pagado';
    case Voided = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de pago',
            self::Partial => 'Pago parcial',
            self::Paid => 'Pagado',
            self::Voided => 'Anulado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-300',
            self::Partial => 'bg-blue-100 text-blue-800 dark:bg-blue-500/15 dark:text-blue-300',
            self::Paid => 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300',
            self::Voided => 'bg-gray-200 text-gray-600 line-through dark:bg-gray-500/20 dark:text-gray-400',
        };
    }
}
