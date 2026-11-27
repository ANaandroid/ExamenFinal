<?php

namespace App\Services\Billing;

use App\Models\CashSession;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Apertura y cierre de la caja (una sola caja abierta a la vez).
 */
class CashRegisterService
{
    public function current(): ?CashSession
    {
        return CashSession::query()->open()->latest('id')->first();
    }

    /** @throws ValidationException si ya hay una caja abierta */
    public function open(int $openingCents, User $user): CashSession
    {
        return DB::transaction(function () use ($openingCents, $user) {
            if (CashSession::query()->open()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['opening_amount' => 'Ya hay una caja abierta.']);
            }

            return CashSession::create([
                'opened_by' => $user->id,
                'opened_at' => now(),
                'opening_amount' => Money::fromCents($openingCents),
            ]);
        });
    }

    /**
     * Cierra la caja guardando el efectivo esperado y el contado.
     *
     * @throws ValidationException si la caja ya estaba cerrada
     */
    public function close(CashSession $session, int $countedCents, User $user, ?string $notes = null): CashSession
    {
        return DB::transaction(function () use ($session, $countedCents, $user, $notes) {
            $session = CashSession::query()->lockForUpdate()->findOrFail($session->id);

            if (! $session->isOpen()) {
                throw ValidationException::withMessages(['counted_amount' => 'La caja ya está cerrada.']);
            }

            $session->update([
                'closed_by' => $user->id,
                'closed_at' => now(),
                'expected_amount' => Money::fromCents($session->expectedCashCents()),
                'counted_amount' => Money::fromCents($countedCents),
                'notes' => $notes,
            ]);

            return $session;
        });
    }

    /** @throws ValidationException si no hay caja abierta */
    public function requireOpen(): CashSession
    {
        return $this->current() ?? throw ValidationException::withMessages([
            'amount' => 'Primero abre la caja del día para registrar pagos.',
        ]);
    }
}
