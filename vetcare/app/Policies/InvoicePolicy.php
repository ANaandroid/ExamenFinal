<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/**
 * Cobros y comprobantes: recepción y administrador. Anular: solo el administrador.
 */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isFrontDesk();
    }

    public function create(User $user): bool
    {
        return $user->isFrontDesk();
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $user->isFrontDesk() && ! $invoice->isVoided() && $invoice->balanceCents() > 0;
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && ! $invoice->isVoided();
    }
}
