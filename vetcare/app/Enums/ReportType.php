<?php

namespace App\Enums;

/**
 * Reportes disponibles para el administrador (pantalla y exportación CSV).
 */
enum ReportType: string
{
    case Income = 'ingresos';
    case AppointmentsByStatus = 'citas-por-estado';
    case TopServices = 'servicios';
    case Species = 'especies';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Ingresos cobrados por mes',
            self::AppointmentsByStatus => 'Citas por estado',
            self::TopServices => 'Servicios más pedidos',
            self::Species => 'Especies atendidas',
        };
    }

    /** @return list<string> encabezados del CSV */
    public function headers(): array
    {
        return match ($this) {
            self::Income => ['Mes', 'Ingresos cobrados', 'Pagos'],
            self::AppointmentsByStatus => ['Estado', 'Citas'],
            self::TopServices => ['Servicio', 'Citas', 'Facturado'],
            self::Species => ['Especie', 'Mascotas atendidas'],
        };
    }
}
