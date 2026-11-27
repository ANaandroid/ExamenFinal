<?php

namespace App\Services\Billing;

use App\Models\Appointment;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\Inventory\StockService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cargos pendientes de cobro ("cobro automático").
 *
 * Regla de stock: solo addProduct() descuenta stock (origen = el cargo). Los
 * cargos de una vacunación NO descuentan: la vacunación ya lo hizo.
 */
class ChargeService
{
    public function __construct(private readonly StockService $stock) {}

    /** Cargo del servicio de una cita atendida, con su precio congelado. Idempotente. */
    public function chargeAppointment(Appointment $appointment): Charge
    {
        $appointment->loadMissing(['pet', 'service']);

        // Una cita antigua o creada sin precio cobra el precio vigente del servicio.
        $price = $appointment->price ?? $appointment->service->price;

        return Charge::firstOrCreate(
            ['source_type' => $appointment->getMorphClass(), 'source_id' => $appointment->id],
            [
                'client_id' => $appointment->pet->client_id,
                'pet_id' => $appointment->pet_id,
                'service_id' => $appointment->service_id,
                'description' => "{$appointment->service->name} — {$appointment->pet->name}",
                'quantity' => 1,
                'unit_price' => $price,
                'total' => $price,
            ],
        );
    }

    /** Cargo del producto usado en una vacunación (sin volver a descontar stock). Idempotente. */
    public function chargeVaccination(Vaccination $vaccination, ?User $user): ?Charge
    {
        if ($vaccination->product_id === null) {
            return null;
        }

        $vaccination->loadMissing(['pet', 'product']);

        return Charge::firstOrCreate(
            ['source_type' => $vaccination->getMorphClass(), 'source_id' => $vaccination->id],
            [
                'client_id' => $vaccination->pet->client_id,
                'pet_id' => $vaccination->pet_id,
                'product_id' => $vaccination->product_id,
                'description' => "{$vaccination->product->name} — {$vaccination->pet->name}",
                'quantity' => 1,
                'unit_price' => $vaccination->product->sale_price,
                'total' => $vaccination->product->sale_price,
                'created_by' => $user?->id,
            ],
        );
    }

    /**
     * Producto vendido o usado en la atención: crea el cargo y descuenta el stock.
     *
     * @throws ValidationException si no hay stock suficiente
     */
    public function addProduct(?Client $client, ?Pet $pet, Product $product, float $quantity, User $user, ?ProductBatch $batch = null): Charge
    {
        return DB::transaction(function () use ($client, $pet, $product, $quantity, $user, $batch) {
            $charge = Charge::create([
                'client_id' => $client?->id,
                'pet_id' => $pet?->id,
                'product_id' => $product->id,
                'description' => $product->name.($pet ? " — {$pet->name}" : ''),
                'quantity' => $quantity,
                'unit_price' => $product->sale_price,
                'total' => Money::fromCents(Money::lineTotal($product->sale_price, $quantity)),
                'created_by' => $user->id,
            ]);

            $this->stock->consume($charge, $product, $quantity, 'Venta: '.($client?->full_name ?? config('vetcare.billing.walk_in_customer')), $user, $batch);

            return $charge;
        });
    }

    /**
     * Quita un cargo pendiente (error o cortesía). Si descontó stock, lo devuelve.
     *
     * @throws ValidationException si el cargo ya está en un comprobante
     */
    public function removePending(Charge $charge, User $user): void
    {
        DB::transaction(function () use ($charge, $user) {
            $charge = Charge::query()->lockForUpdate()->findOrFail($charge->id);

            if (! $charge->isPending()) {
                throw ValidationException::withMessages(['charge' => 'El cargo ya fue facturado; anula el comprobante.']);
            }

            $this->stock->restore($charge, 'Cargo eliminado', $user);
            $charge->delete();
        });
    }

    /** ¿El cargo de esta vacunación ya está en un comprobante vigente? */
    public function isBilled(Vaccination $vaccination): bool
    {
        return Charge::query()
            ->where('source_type', $vaccination->getMorphClass())
            ->where('source_id', $vaccination->id)
            ->whereNotNull('invoice_id')
            ->whereNull('cancelled_at')
            ->exists();
    }

    /** Al borrar una vacunación, su cargo se quita si aún no se cobró. */
    public function removeForVaccination(Vaccination $vaccination): void
    {
        Charge::query()
            ->where('source_type', $vaccination->getMorphClass())
            ->where('source_id', $vaccination->id)
            ->pending()
            ->delete();
    }
}
