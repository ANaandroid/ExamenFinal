<?php

namespace App\Services;

use App\Data\AppointmentData;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\Veterinarian;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso de la agenda: reservar, reprogramar y cambiar el estado de una cita.
 */
class AppointmentBookingService
{
    public function __construct(private readonly AppointmentScheduler $scheduler) {}

    /**
     * Reserva una cita. El personal la deja confirmada; el cliente, pendiente.
     *
     * @throws ValidationException si el horario ya no está disponible
     */
    public function book(AppointmentData $data, User $bookedBy): Appointment
    {
        return DB::transaction(function () use ($data, $bookedBy) {
            $service = $this->ensureSlotIsAvailable($data);

            return Appointment::create([
                ...$this->attributes($data, $service),
                'created_by' => $bookedBy->id,
                'status' => $bookedBy->isStaff() ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
            ]);
        });
    }

    /**
     * @throws ValidationException si el nuevo horario no está disponible
     */
    public function reschedule(Appointment $appointment, AppointmentData $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data) {
            $service = $this->ensureSlotIsAvailable($data, $appointment->id);

            $appointment->update($this->attributes($data, $service));

            return $appointment;
        });
    }

    /**
     * @throws ValidationException si la transición no está permitida
     */
    public function changeStatus(Appointment $appointment, AppointmentStatus $status, ?string $cancellationReason = null): void
    {
        if (! $appointment->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Una cita {$appointment->status->label()} no puede pasar a {$status->label()}.",
            ]);
        }

        $appointment->update([
            'status' => $status,
            'cancellation_reason' => $status === AppointmentStatus::Cancelled ? $cancellationReason : null,
        ]);
    }

    /**
     * Vuelve a validar el horario dentro de la transacción, bloqueando al
     * veterinario para que dos reservas simultáneas no tomen el mismo espacio.
     */
    private function ensureSlotIsAvailable(AppointmentData $data, ?int $ignoreAppointmentId = null): Service
    {
        $vet = Veterinarian::query()->lockForUpdate()->findOrFail($data->veterinarianId);
        $service = Service::findOrFail($data->serviceId);

        $reason = $this->scheduler->rejectionReason($vet, $data->petId, $data->startsAt, $service, $ignoreAppointmentId);

        if ($reason !== null) {
            throw ValidationException::withMessages(['time' => $reason]);
        }

        return $service;
    }

    /** @return array<string, mixed> */
    private function attributes(AppointmentData $data, Service $service): array
    {
        return [
            'pet_id' => $data->petId,
            'veterinarian_id' => $data->veterinarianId,
            'service_id' => $service->id,
            'starts_at' => $data->startsAt,
            'ends_at' => $data->startsAt->addMinutes($service->duration_minutes),
            'reason' => $data->reason,
            'notes' => $data->notes,
            'price' => $service->price, // se congela el precio vigente al reservar
        ];
    }
}
