<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;

/**
 * La receta la ve el personal y el dueño de la mascota. Se escribe junto con
 * la consulta (MedicalRecordPolicy).
 */
class PrescriptionPolicy
{
    public function view(User $user, Prescription $prescription): bool
    {
        return $user->isStaff() || $prescription->medicalRecord->pet->isOwnedBy($user);
    }
}
