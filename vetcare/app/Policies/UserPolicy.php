<?php

namespace App\Policies;

use App\Models\User;

/**
 * Gestión del personal de la clínica: solo el administrador.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Editar a un miembro del personal (no a los clientes, que se gestionan aparte). */
    public function update(User $user, User $staff): bool
    {
        return $user->isAdmin() && $staff->isStaff();
    }

    public function manageSchedule(User $user, User $staff): bool
    {
        return $this->update($user, $staff) && $staff->isVeterinarian();
    }
}
