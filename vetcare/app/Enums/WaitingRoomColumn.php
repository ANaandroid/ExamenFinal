<?php

namespace App\Enums;

/**
 * Columnas del tablero de la sala de espera. Se deducen del estado y de las
 * marcas de tiempo de la cita (no son estados guardados).
 */
enum WaitingRoomColumn: string
{
    case Expected = 'por-llegar';
    case Waiting = 'en-espera';
    case InConsultation = 'en-consulta';
    case Done = 'atendida';

    public function label(): string
    {
        return match ($this) {
            self::Expected => 'Por llegar',
            self::Waiting => 'En espera',
            self::InConsultation => 'En consulta',
            self::Done => 'Atendida',
        };
    }

    public function accentClasses(): string
    {
        return match ($this) {
            self::Expected => 'border-gray-300',
            self::Waiting => 'border-amber-400',
            self::InConsultation => 'border-indigo-500',
            self::Done => 'border-green-500',
        };
    }
}
