<?php

namespace App\Policies;

use App\Models\MedicalRecordAttachment;
use App\Models\User;

/**
 * Descarga: el personal y el dueño de la mascota. Borrar: quien puede editar
 * la consulta (su veterinario o el administrador).
 */
class MedicalRecordAttachmentPolicy
{
    public function view(User $user, MedicalRecordAttachment $attachment): bool
    {
        return $user->can('view', $attachment->medicalRecord);
    }

    public function delete(User $user, MedicalRecordAttachment $attachment): bool
    {
        return $user->can('update', $attachment->medicalRecord);
    }
}
