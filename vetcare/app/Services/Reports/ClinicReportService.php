<?php

namespace App\Services\Reports;

use App\Data\DateRange;
use App\Enums\AppointmentStatus;
use App\Enums\PetSpecies;
use App\Enums\ReportType;
use App\Models\Appointment;
use App\Models\InvoiceItem;
use App\Models\Payment;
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
     * Ingresos COBRADOS por mes (pagos menos devoluciones), incluye meses sin ingresos.
     *
     * @return list<array{0: string, 1: float, 2: int}>
     */
    public function incomeByMonth(DateRange $range): array
    {
        $month = $this->monthExpression('created_at');

        $totals = Payment::query()
            ->whereBetween('created_at', $range->bounds())
            ->selectRaw("{$month} as month, SUM(amount) as total, SUM(CASE WHEN amount > 0 THEN 1 ELSE 0 END) as payments")
            ->groupByRaw($month)
            ->toBase()
            ->get()
            ->keyBy('month');

        $rows = [];
        foreach (CarbonPeriod::create($range->from->startOfMonth(), '1 month', $range->to) as $date) {
            $key = $date->format('Y-m');
            $rows[] = [$key, round((float) ($totals[$key]->total ?? 0), 2), (int) ($totals[$key]->payments ?? 0)];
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

    /**
     * Servicios con más citas y lo facturado por ellos (comprobantes no anulados).
     *
     * @return list<array{0: string, 1: int, 2: float}>
     */
    public function topServices(DateRange $range): array
    {
        $services = Appointment::query()
            ->join('services', 'services.id', '=', 'appointments.service_id')
            ->whereIn('appointments.status', AppointmentStatus::blocking())
            ->whereBetween('appointments.starts_at', $range->bounds())
            ->selectRaw('services.id, services.name, COUNT(*) as total')
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->limit((int) config('vetcare.reports.top_services'))
            ->toBase()
            ->get();

        $billed = InvoiceItem::query()
            ->join('charges', 'charges.id', '=', 'invoice_items.charge_id')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereNull('invoices.voided_at')
            ->whereBetween('invoices.issued_at', $range->bounds())
            ->whereIn('charges.service_id', $services->pluck('id'))
            ->selectRaw('charges.service_id, SUM(invoice_items.total) as income')
            ->groupBy('charges.service_id')
            ->toBase()
            ->pluck('income', 'service_id');

        return $services
            ->map(fn ($row) => [$row->name, (int) $row->total, round((float) ($billed[$row->id] ?? 0), 2)])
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
