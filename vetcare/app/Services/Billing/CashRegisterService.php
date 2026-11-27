<?php

namespace App\Services\Billing;

use App\Models\CashSession;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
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

    /**
     * Caja abierta, bloqueada hasta que termine la transacción actual. Se usa al
     * registrar pagos o devoluciones para que nadie cierre la caja a mitad de camino
     * (el cierre bloquea la misma fila). Debe llamarse dentro de una transacción.
     */
    public function lockCurrent(): ?CashSession
    {
        return CashSession::query()->open()->latest('id')->lockForUpdate()->first();
    }

    /**
     * Abre la caja. Que solo exista una abierta lo garantiza la base de datos
     * (índice único sobre open_marker), así que dos aperturas simultáneas no pasan.
     *
     * @throws ValidationException si ya hay una caja abierta
     */
    public function open(int $openingCents, User $user): CashSession
    {
        $alreadyOpen = ValidationException::withMessages(['opening_amount' => 'Ya hay una caja abierta.']);

        if ($this->current() !== null) {
            throw $alreadyOpen;
        }

        try {
            return DB::transaction(fn () => CashSession::create([
                'opened_by' => $user->id,
                'opened_at' => now(),
                'opening_amount' => Money::fromCents($openingCents),
                'open_marker' => CashSession::OPEN_MARKER,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw $alreadyOpen; // otra persona abrió la caja en el mismo instante
        }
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
                'open_marker' => null, // libera el lugar de "caja abierta"

                'expected_amount' => Money::fromCents($session->expectedCashCents()),
                'counted_amount' => Money::fromCents($countedCents),
                'notes' => $notes,
            ]);

            return $session;
        });
    }

    /**
     * Caja abierta y bloqueada (llamar dentro de una transacción).
     *
     * @throws ValidationException si no hay caja abierta
     */
    public function requireOpen(): CashSession
    {
        return $this->lockCurrent() ?? throw ValidationException::withMessages([
            'amount' => 'Primero abre la caja del día para registrar pagos.',
        ]);
    }
}
