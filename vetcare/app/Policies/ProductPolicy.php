<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * El personal consulta el inventario; lo administran la recepción y el admin.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Product $product): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isFrontDesk();
    }

    /** Registrar entradas, salidas y ajustes de stock. */
    public function moveStock(User $user, Product $product): bool
    {
        return $user->isFrontDesk();
    }
}
