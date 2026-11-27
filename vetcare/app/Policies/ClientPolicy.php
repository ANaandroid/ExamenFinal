<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * El personal consulta a los clientes (dueños); sus datos de contacto solo
 * los registran y modifican la recepción y el administrador.
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Client $client): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function update(User $user, Client $client): bool
    {
        return $user->isFrontDesk();
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->isFrontDesk();
    }
}
