<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;

/**
 * Solo el veterinario de la cita (o el administrador) escribe en la historia
 * clínica; el personal la consulta y el cliente solo ve la de sus mascotas.
 */
class MedicalRecordPolicy
{
    public function view(User $user, MedicalRecord $record): bool
    {
        return $user->isStaff() || $record->pet->isOwnedBy($user);
    }

    /** Registrar la consulta de una cita que todavía no se ha atendido. */
    public function create(User $user, Appointment $appointment): bool
    {
        return ($user->isAdmin() || $appointment->isAssignedTo($user))
            && $appointment->status->canTransitionTo(AppointmentStatus::Completed)
            && ! $appointment->medicalRecord()->exists();
    }

    public function update(User $user, MedicalRecord $record): bool
    {
        return $user->isAdmin() || $record->isAuthoredBy($user);
    }

    /** Borrar la consulta (y sus adjuntos): solo el administrador. */
    public function delete(User $user, MedicalRecord $record): bool
    {
        return $user->isAdmin();
    }
}
