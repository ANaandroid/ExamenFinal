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
