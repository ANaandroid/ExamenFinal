<?php

namespace App\Policies;

use App\Models\Charge;
use App\Models\User;

class ChargePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function create(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function delete(User $user, Charge $charge): bool
    {
        return $user->isFrontDesk() && $charge->isPending();
    }
}
