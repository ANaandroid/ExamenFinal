<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pendiente';
    case Confirmed = 'confirmada';
    case Completed = 'atendida';
    case Cancelled = 'cancelada';
    case NoShow = 'no_asistio';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Confirmed => 'Confirmada',
            self::Completed => 'Atendida',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'No asistió',
        };
    }

    /** Clases de Tailwind para la etiqueta del estado. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-300',
            self::Confirmed => 'bg-blue-100 text-blue-800 dark:bg-blue-500/15 dark:text-blue-300',
            self::Completed => 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300',
            self::Cancelled => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
            self::NoShow => 'bg-gray-100 text-gray-800 dark:bg-gray-500/20 dark:text-gray-300',
        };
    }

    /** La cita todavía puede atenderse, reprogramarse o cancelarse. */
    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /**
     * Una cita cerrada (atendida, cancelada o no asistió) no se reabre: para
     * volver a atenderla se reserva una nueva, que valida el horario.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->nextStatuses(), true);
    }

    /** @return list<self> */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Completed, self::Cancelled, self::NoShow],
            self::Confirmed => [self::Completed, self::Cancelled, self::NoShow],
            self::Completed, self::Cancelled, self::NoShow => [],
        };
    }

    /**
     * Estados de una cita que sigue en curso.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /**
     * Estados que ocupan un espacio en la agenda.
     *
     * @return list<self>
     */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed, self::Completed];
    }
}
