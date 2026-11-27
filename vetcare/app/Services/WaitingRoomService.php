<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\WaitingRoomColumn;
use App\Models\Appointment;
use App\Models\Veterinarian;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Tablero del día: llegada del paciente e inicio de la consulta.
 */
class WaitingRoomService
{
    /**
     * Citas de hoy agrupadas por columna (sin canceladas ni inasistencias).
     *
     * @return Collection<string, Collection<int, Appointment>>
     */
    public function board(?Veterinarian $veterinarian = null): Collection
    {
        $appointments = Appointment::query()
            ->with(['pet.client', 'service', 'veterinarian.user'])
            ->forVeterinarian($veterinarian)
            ->whereDate('starts_at', today())
            ->whereIn('status', AppointmentStatus::blocking())
            ->orderBy('starts_at')
            ->get();

        return collect(WaitingRoomColumn::cases())->mapWithKeys(fn (WaitingRoomColumn $column) => [
            $column->value => $appointments->filter(fn (Appointment $a) => $a->waitingRoomColumn() === $column)->values(),
        ]);
    }

    /** @throws ValidationException si ya se había registrado la llegada */
    public function checkIn(Appointment $appointment): void
    {
        // Actualización condicional: dos clics simultáneos no registran dos llegadas.
        $updated = Appointment::query()
            ->whereKey($appointment->id)
            ->whereNull('checked_in_at')
            ->whereIn('status', AppointmentStatus::open())
            ->update(['checked_in_at' => now()]);

        if (! $updated) {
            throw ValidationException::withMessages(['appointment' => 'La llegada de esta cita ya fue registrada.']);
        }
    }

    /** @throws ValidationException si el paciente no llegó o la consulta ya empezó */
    public function startConsultation(Appointment $appointment): void
    {
        $updated = Appointment::query()
            ->whereKey($appointment->id)
            ->whereNotNull('checked_in_at')
            ->whereNull('consultation_started_at')
            ->whereIn('status', AppointmentStatus::open())
            ->update(['consultation_started_at' => now()]);

        if (! $updated) {
            throw ValidationException::withMessages(['appointment' => 'No se puede iniciar la consulta de esta cita.']);
        }
    }
}
