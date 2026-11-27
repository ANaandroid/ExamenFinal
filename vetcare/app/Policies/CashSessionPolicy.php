<?php

namespace App\Policies;

use App\Models\CashSession;
use App\Models\User;

class CashSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function open(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function close(User $user, CashSession $session): bool
    {
        return $user->isFrontDesk() && $session->isOpen();
    }
}
