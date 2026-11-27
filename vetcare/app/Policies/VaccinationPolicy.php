<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;
use App\Models\Vaccination;

/**
 * El carnet lo escriben el veterinario y el administrador; lo ve quien
 * puede ver la mascota (PetPolicy::view).
 */
class VaccinationPolicy
{
    public function create(User $user, Pet $pet): bool
    {
        return ($user->isAdmin() || $user->isVeterinarian()) && ! $pet->deceased;
    }

    public function update(User $user, Vaccination $vaccination): bool
    {
        return $user->isAdmin() || $vaccination->isAppliedBy($user);
    }

    public function delete(User $user, Vaccination $vaccination): bool
    {
        return $this->update($user, $vaccination);
    }
}
