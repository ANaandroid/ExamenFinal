<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // el listado se filtra con Appointment::visibleTo()
    }

    /** Agenda general (calendario de todos los veterinarios). */
    public function viewCalendar(User $user): bool
    {
        return $user->isStaff();
    }

    /** Tablero de la sala de espera. */
    public function viewWaitingRoom(User $user): bool
    {
        return $user->isStaff();
    }

    /** "Llegó": la recepción registra la llegada de una cita abierta de hoy. */
    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->isFrontDesk()
            && $appointment->status->isOpen()
            && $appointment->checked_in_at === null
            && $appointment->starts_at->isToday();
    }

    /** "Iniciar consulta": el veterinario asignado (o el admin), con el paciente ya en sala. */
    public function startConsultation(User $user, Appointment $appointment): bool
    {
        return ($user->isAdmin() || $appointment->isAssignedTo($user))
            && $appointment->status->isOpen()
            && $appointment->checked_in_at !== null
            && $appointment->consultation_started_at === null;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isStaff() || $appointment->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->isStaff() || $user->client()->exists();
    }

    /** Reprogramar o editar los datos de la cita. */
    public function update(User $user, Appointment $appointment): bool
    {
        if ($user->isFrontDesk()) {
            return $appointment->status->isOpen();
        }

        return $appointment->isOwnedBy($user) && $appointment->isUpcomingAndOpen();
    }

    public function changeStatus(User $user, Appointment $appointment, AppointmentStatus $status): bool
    {
        if (! $appointment->status->canTransitionTo($status)) {
            return false;
        }

        if ($user->isFrontDesk()) {
            return true;
        }

        if ($user->isVeterinarian()) {
            return $appointment->isAssignedTo($user);
        }

        // El cliente solo puede cancelar sus propias citas futuras.
        return $status === AppointmentStatus::Cancelled
            && $appointment->isOwnedBy($user)
            && $appointment->isUpcomingAndOpen();
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin();
    }
}
