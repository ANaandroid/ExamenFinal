<?php

namespace App\Enums;

/**
 * Roles del sistema (se guardan con Spatie Permission usando el valor del enum).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Veterinarian = 'veterinario';
    case Receptionist = 'recepcionista';
    case Client = 'cliente';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Veterinarian => 'Veterinario',
            self::Receptionist => 'Recepcionista',
            self::Client => 'Cliente',
        };
    }

    /**
     * Roles del personal de la clínica.
     *
     * @return list<self>
     */
    public static function staff(): array
    {
        return [self::Admin, self::Veterinarian, self::Receptionist];
    }

    /**
     * Roles que gestionan la recepción (clientes, mascotas y agenda).
     *
     * @return list<self>
     */
    public static function frontDesk(): array
    {
        return [self::Admin, self::Receptionist];
    }
}
