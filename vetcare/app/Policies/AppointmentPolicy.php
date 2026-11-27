<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isStaff() || $this->owns($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->isStaff() || $user->client()->exists();
    }

    /** Reprogramar / editar datos de la cita. */
    public function update(User $user, Appointment $appointment): bool
    {
        if ($user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_RECEPTION])) {
            return in_array($appointment->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED]);
        }

        return $user->isClient() && $this->owns($user, $appointment) && $appointment->isCancellable();
    }

    /** Cambiar el estado a $status. */
    public function changeStatus(User $user, Appointment $appointment, string $status): bool
    {
        if ($user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_RECEPTION])) {
            return true;
        }

        if ($user->hasRole(User::ROLE_VET)) {
            return $appointment->veterinarian?->user_id === $user->id;
        }

        // El cliente solo puede cancelar sus propias citas futuras.
        return $status === Appointment::STATUS_CANCELLED
            && $this->owns($user, $appointment)
            && $appointment->isCancellable();
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    private function owns(User $user, Appointment $appointment): bool
    {
        return $appointment->pet?->client?->user_id === $user->id;
    }
}
