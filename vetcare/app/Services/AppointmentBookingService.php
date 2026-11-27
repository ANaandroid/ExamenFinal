<?php

namespace App\Services;

use App\Data\AppointmentData;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\Veterinarian;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentRescheduled;
use App\Notifications\ClientMailNotification;
use App\Services\Billing\ChargeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso de la agenda: reservar, reprogramar y cambiar el estado de una cita.
 */
class AppointmentBookingService
{
    public function __construct(
        private readonly AppointmentScheduler $scheduler,
        private readonly ChargeService $charges,
    ) {}

    /**
     * Reserva una cita. El personal la deja confirmada; el cliente, pendiente.
     *
     * @throws ValidationException si el horario ya no está disponible
     */
    public function book(AppointmentData $data, User $bookedBy): Appointment
    {
        return DB::transaction(function () use ($data, $bookedBy) {
            $service = $this->ensureSlotIsAvailable($data);

            $appointment = Appointment::create([
                ...$this->attributes($data, $service),
                'created_by' => $bookedBy->id,
                'status' => $bookedBy->isStaff() ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
            ]);

            $this->notifyOwner($appointment, new AppointmentBooked($appointment));

            return $appointment;
        });
    }

    /**
     * @throws ValidationException si el nuevo horario no está disponible
     */
    public function reschedule(Appointment $appointment, AppointmentData $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data) {
            $service = $this->ensureSlotIsAvailable($data, $appointment->id);
            $previousStartsAt = $appointment->starts_at;

            $appointment->update($this->attributes($data, $service));

            if (! $appointment->starts_at->equalTo($previousStartsAt)) {
                // El recordatorio se vuelve a enviar para la nueva fecha.
                $appointment->update(['reminder_sent_at' => null]);
                $this->notifyOwner($appointment, new AppointmentRescheduled($appointment, $previousStartsAt));
            }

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

        DB::transaction(function () use ($appointment, $status, $cancellationReason) {
            $appointment->update([
                'status' => $status,
                'cancellation_reason' => $status === AppointmentStatus::Cancelled ? $cancellationReason : null,
            ]);

            // Cobro automático: la cita atendida genera su cargo pendiente.
            if ($status === AppointmentStatus::Completed) {
                $this->charges->chargeAppointment($appointment);
            }
        });

        if ($status === AppointmentStatus::Cancelled) {
            $this->notifyOwner($appointment, new AppointmentCancelled($appointment));
        }
    }

    /** Avisa al dueño de la mascota (en cola, después de confirmar la transacción). */
    private function notifyOwner(Appointment $appointment, ClientMailNotification $notification): void
    {
        $appointment->loadMissing(['pet.client', 'service', 'veterinarian.user']);

        $appointment->pet?->client?->notify($notification);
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
