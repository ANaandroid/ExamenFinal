<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pet $pet): bool
    {
        return $user->isStaff() || $this->owns($user, $pet);
    }

    public function create(User $user): bool
    {
        return $user->isStaff() || $user->client()->exists();
    }

    public function update(User $user, Pet $pet): bool
    {
        return $user->isStaff() || $this->owns($user, $pet);
    }

    public function delete(User $user, Pet $pet): bool
    {
        return $user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_RECEPTION]);
    }

    private function owns(User $user, Pet $pet): bool
    {
        return $pet->client?->user_id === $user->id;
    }
}
