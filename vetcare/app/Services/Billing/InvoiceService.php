<?php

namespace App\Services\Billing;

use App\Contracts\TaxDocumentGateway;
use App\Enums\PaymentMethod;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Services\Inventory\StockService;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Comprobantes internos: emitir (desde cargos o venta de mostrador) y anular.
 */
class InvoiceService
{
    /** Reintentos si dos comprobantes toman el mismo número a la vez. */
    private const NUMBERING_ATTEMPTS = 3;

    public function __construct(
        private readonly ChargeService $charges,
        private readonly PaymentService $payments,
        private readonly CashRegisterService $cash,
        private readonly StockService $stock,
        private readonly TaxDocumentGateway $taxDocuments,
    ) {}

    /**
     * Agrupa cargos pendientes del cliente en un comprobante.
     *
     * @param  list<int>  $chargeIds
     *
     * @throws ValidationException si algún cargo ya no está pendiente o el descuento es mayor al subtotal
     */
    public function issueFromCharges(?Client $client, array $chargeIds, int $discountCents, User $user, ?string $customerName = null): Invoice
    {
        $invoice = retry(self::NUMBERING_ATTEMPTS, fn () => DB::transaction(function () use ($client, $chargeIds, $discountCents, $user, $customerName) {
            // Bloquea los cargos: dos cajeros no pueden facturar el mismo cargo.
            $charges = Charge::query()->whereKey($chargeIds)->lockForUpdate()->get();

            if ($charges->isEmpty() || $charges->count() !== count(array_unique($chargeIds))
                || $charges->contains(fn (Charge $c) => ! $c->isPending() || $c->client_id !== $client?->id)) {
                throw ValidationException::withMessages(['charge_ids' => 'Algunos cargos ya no están pendientes. Actualiza la página.']);
            }

            $subtotal = $charges->sum(fn (Charge $c) => Money::toCents($c->total));

            if ($discountCents < 0 || $discountCents > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'El descuento no puede ser mayor que el subtotal.']);
            }

            $invoice = Invoice::create([
                'series' => config('vetcare.billing.series'),
                'number' => $this->nextNumber(),
                'client_id' => $client?->id,
                'customer_name' => $client?->full_name ?? ($customerName ?: config('vetcare.billing.walk_in_customer')),
                'subtotal' => Money::fromCents($subtotal),
                'discount' => Money::fromCents($discountCents),
                'total' => Money::fromCents($subtotal - $discountCents),
                'issued_by' => $user->id,
                'issued_at' => now(),
            ]);

            $invoice->items()->createMany($charges->map(fn (Charge $c) => [
                'charge_id' => $c->id,
                'description' => $c->description,
                'quantity' => $c->quantity,
                'unit_price' => $c->unit_price,
                'total' => $c->total,
            ])->all());

            Charge::query()->whereKey($charges->modelKeys())->update(['invoice_id' => $invoice->id]);

            return $invoice;
        }), when: fn ($e) => $e instanceof UniqueConstraintViolationException);

        DB::afterCommit(fn () => $this->taxDocuments->issued($invoice));

        return $invoice;
    }

    /**
     * Venta de mostrador sin cita: crea los cargos (descontando stock), el
     * comprobante y, si se indica, el pago. Todo o nada.
     *
     * @param  list<array{product: Product, quantity: float, batch: ?ProductBatch}>  $lines
     * @param  array{method: PaymentMethod, amount_cents: int, reference: ?string}|null  $payment
     */
    public function counterSale(?Client $client, ?string $customerName, array $lines, int $discountCents, User $user, ?array $payment = null): Invoice
    {
        return DB::transaction(function () use ($client, $customerName, $lines, $discountCents, $user, $payment) {
            $chargeIds = array_map(
                fn (array $line) => $this->charges->addProduct($client, null, $line['product'], $line['quantity'], $user, $line['batch'] ?? null)->id,
                $lines,
            );

            $invoice = $this->issueFromCharges($client, $chargeIds, $discountCents, $user, $customerName);

            if ($payment !== null && $payment['amount_cents'] > 0) {
                $this->payments->register($invoice, $payment['method'], $payment['amount_cents'], $user, $payment['reference'] ?? null);
            }

            return $invoice;
        });
    }

    /**
     * Anula el comprobante: devuelve lo cobrado (en la caja abierta), devuelve
     * al inventario los productos vendidos y cancela sus cargos. No se borra nada.
     *
     * @throws ValidationException si ya estaba anulado, o si hay que devolver dinero y la caja está cerrada
     */
    public function void(Invoice $invoice, string $reason, User $user): Invoice
    {
        $invoice = DB::transaction(function () use ($invoice, $reason, $user) {
            $invoice = Invoice::query()->with('payments')->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isVoided()) {
                throw ValidationException::withMessages(['void_reason' => 'El comprobante ya está anulado.']);
            }

            // Devolución por cada método con saldo cobrado.
            $paidByMethod = $invoice->payments->groupBy(fn ($p) => $p->method->value)
                ->map(fn ($group) => $group->sum(fn ($p) => Money::toCents($p->amount)))
                ->filter(fn (int $cents) => $cents > 0);

            if ($paidByMethod->isNotEmpty()) {
                $session = $this->cash->lockCurrent() ?? throw ValidationException::withMessages([
                    'void_reason' => 'Abre la caja para registrar la devolución del dinero cobrado.',
                ]);

                foreach ($paidByMethod as $method => $cents) {
                    $invoice->payments()->create([
                        'cash_session_id' => $session->id,
                        'method' => PaymentMethod::from($method),
                        'amount' => Money::fromCents(-$cents),
                        'reference' => 'Devolución por anulación',
                        'received_by' => $user->id,
                    ]);
                }
            }

            foreach ($invoice->charges()->get() as $charge) {
                $this->stock->restore($charge, "Anulación {$invoice->code()}", $user);
                $charge->update(['cancelled_at' => now()]);
            }

            $invoice->update(['voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => $reason]);

            return $invoice;
        });

        DB::afterCommit(fn () => $this->taxDocuments->voided($invoice));

        return $invoice;
    }

    private function nextNumber(): int
    {
        return (int) Invoice::query()->where('series', config('vetcare.billing.series'))->max('number') + 1;
    }
}
