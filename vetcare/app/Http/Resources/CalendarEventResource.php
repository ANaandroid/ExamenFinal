<?php

namespace App\Http\Resources;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cita en el formato de evento que espera FullCalendar.
 *
 * @mixin Appointment
 */
class CalendarEventResource extends JsonResource
{
    /** Color de las citas ya atendidas. */
    private const COMPLETED_COLOR = '#9ca3af';

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => "{$this->pet->name} · {$this->service->name}",
            // Hora local de la clínica sin zona horaria: el calendario la muestra tal cual.
            'start' => $this->starts_at->format('Y-m-d\TH:i:s'),
            'end' => $this->ends_at->format('Y-m-d\TH:i:s'),
            'url' => route('appointments.show', $this->resource),
            'backgroundColor' => $this->status === AppointmentStatus::Completed ? self::COMPLETED_COLOR : $this->veterinarian->color,
            'borderColor' => $this->veterinarian->color,
            'extendedProps' => [
                'veterinarian' => $this->veterinarian->name,
                'status' => $this->status->label(),
            ],
        ];
    }
}
