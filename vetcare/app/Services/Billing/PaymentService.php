<?php

namespace App\Services\Billing;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pagos parciales o totales de un comprobante, en la caja abierta.
 */
class PaymentService
{
    public function __construct(private readonly CashRegisterService $cash) {}

    /** @throws ValidationException si la caja está cerrada, el comprobante anulado o el monto excede el saldo */
    public function register(Invoice $invoice, PaymentMethod $method, int $amountCents, User $user, ?string $reference = null): Payment
    {
        return DB::transaction(function () use ($invoice, $method, $amountCents, $user, $reference) {
            $session = $this->cash->requireOpen();
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isVoided()) {
                throw ValidationException::withMessages(['amount' => 'El comprobante está anulado.']);
            }

            if ($amountCents <= 0 || $amountCents > $invoice->balanceCents()) {
                throw ValidationException::withMessages([
                    'amount' => 'El monto debe ser mayor que cero y no superar el saldo de '.money(Money::fromCents($invoice->balanceCents())).'.',
                ]);
            }

            return $invoice->payments()->create([
                'cash_session_id' => $session->id,
                'method' => $method,
                'amount' => Money::fromCents($amountCents),
                'reference' => $reference,
                'received_by' => $user->id,
            ]);
        });
    }
}
