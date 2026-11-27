<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // el listado se filtra con Pet::visibleTo()
    }

    public function view(User $user, Pet $pet): bool
    {
        return $user->isStaff() || $pet->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->isStaff() || $user->client()->exists();
    }

    public function update(User $user, Pet $pet): bool
    {
        return $user->isStaff() || $pet->isOwnedBy($user);
    }

    public function delete(User $user, Pet $pet): bool
    {
        return $user->isFrontDesk();
    }
}
