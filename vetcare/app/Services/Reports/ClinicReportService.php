<?php

namespace App\Services\Reports;

use App\Data\DateRange;
use App\Enums\AppointmentStatus;
use App\Enums\PetSpecies;
use App\Enums\ReportType;
use App\Models\Appointment;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de los reportes. Todas las agregaciones se hacen en SQL.
 */
class ClinicReportService
{
    /**
     * Filas de un reporte, listas para el CSV y los gráficos.
     *
     * @return list<list<string|int|float>>
     */
    public function rows(ReportType $type, DateRange $range): array
    {
        return match ($type) {
            ReportType::Income => $this->incomeByMonth($range),
            ReportType::AppointmentsByStatus => $this->appointmentsByStatus($range),
            ReportType::TopServices => $this->topServices($range),
            ReportType::Species => $this->speciesAttended($range),
        };
    }

    /**
     * Ingresos de las citas atendidas por mes (incluye meses sin ingresos).
     *
     * @return list<array{0: string, 1: float, 2: int}>
     */
    public function incomeByMonth(DateRange $range): array
    {
        $month = $this->monthExpression('starts_at');

        $totals = Appointment::query()
            ->where('status', AppointmentStatus::Completed)
            ->whereBetween('starts_at', $range->bounds())
            ->selectRaw("{$month} as month, SUM(price) as total, COUNT(*) as appointments")
            ->groupByRaw($month)
            ->get()
            ->keyBy('month');

        $rows = [];
        foreach (CarbonPeriod::create($range->from->startOfMonth(), '1 month', $range->to) as $date) {
            $key = $date->format('Y-m');
            $rows[] = [$key, round((float) ($totals[$key]->total ?? 0), 2), (int) ($totals[$key]->appointments ?? 0)];
        }

        return $rows;
    }

    /** @return list<array{0: string, 1: int}> */
    public function appointmentsByStatus(DateRange $range): array
    {
        $counts = Appointment::query()
            ->whereBetween('starts_at', $range->bounds())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        return array_map(
            fn (AppointmentStatus $status) => [$status->label(), (int) ($counts[$status->value] ?? 0)],
            AppointmentStatus::cases(),
        );
    }

    /** @return list<array{0: string, 1: int, 2: float}> */
    public function topServices(DateRange $range): array
    {
        return Appointment::query()
            ->join('services', 'services.id', '=', 'appointments.service_id')
            ->whereIn('appointments.status', AppointmentStatus::blocking())
            ->whereBetween('appointments.starts_at', $range->bounds())
            ->selectRaw('services.name, COUNT(*) as total, SUM(CASE WHEN appointments.status = ? THEN appointments.price ELSE 0 END) as income', [AppointmentStatus::Completed->value])
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->limit((int) config('vetcare.reports.top_services'))
            ->toBase()
            ->get()
            ->map(fn ($row) => [$row->name, (int) $row->total, round((float) $row->income, 2)])
            ->all();
    }

    /** @return list<array{0: string, 1: int}> */
    public function speciesAttended(DateRange $range): array
    {
        $counts = Appointment::query()
            ->join('pets', 'pets.id', '=', 'appointments.pet_id')
            ->where('appointments.status', AppointmentStatus::Completed)
            ->whereBetween('appointments.starts_at', $range->bounds())
            ->selectRaw('pets.species, COUNT(DISTINCT pets.id) as total')
            ->groupBy('pets.species')
            ->toBase()
            ->pluck('total', 'species');

        return collect(PetSpecies::cases())
            ->map(fn (PetSpecies $species) => [$species->label(), (int) ($counts[$species->value] ?? 0)])
            ->filter(fn (array $row) => $row[1] > 0)
            ->sortByDesc(fn (array $row) => $row[1])
            ->values()
            ->all();
    }

    /** Agrupa por año-mes según el motor de base de datos. */
    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "DATE_FORMAT({$column}, '%Y-%m')",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "strftime('%Y-%m', {$column})",
        };
    }
}
