<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ÚNICO lugar donde cambia el stock. Regla: cada consumo (una vacunación, una
 * línea de venta...) descuenta stock una sola vez; lo garantizan consume()
 * y el índice único (source_type, source_id, type) de stock_movements.
 */
class StockService
{
    /**
     * Movimiento manual (entrada de mercadería, salida, ajuste de inventario).
     *
     * @throws ValidationException si una salida deja el stock en negativo
     */
    public function record(
        Product $product,
        StockMovementType $type,
        float $quantity,
        string $reason,
        ?User $user,
        ?ProductBatch $batch = null,
    ): StockMovement {
        return DB::transaction(fn () => $this->createMovement($product, $type, $type->signed($quantity), $reason, $user, $batch));
    }

    /**
     * Descuenta stock por un consumo. Si ese consumo ya descontó, devuelve el
     * movimiento existente sin volver a descontar.
     *
     * @throws ValidationException si no hay stock suficiente
     */
    public function consume(Model $source, Product $product, float $quantity, string $reason, ?User $user, ?ProductBatch $batch = null): StockMovement
    {
        return DB::transaction(function () use ($source, $product, $quantity, $reason, $user, $batch) {
            $existing = $this->movementFor($source, StockMovementType::Exit);

            if ($existing !== null) {
                return $existing;
            }

            try {
                return $this->createMovement($product, StockMovementType::Exit, -abs($quantity), $reason, $user, $batch, $source);
            } catch (UniqueConstraintViolationException) {
                // Otro proceso registró el mismo consumo al mismo tiempo.
                return $this->movementFor($source, StockMovementType::Exit);
            }
        });
    }

    /**
     * Devuelve al stock lo que consumió $source (por ejemplo, al anular o
     * borrar). Si no consumió nada o ya se devolvió, no hace nada.
     */
    public function restore(Model $source, string $reason, ?User $user): ?StockMovement
    {
        return DB::transaction(function () use ($source, $reason, $user) {
            $exit = $this->movementFor($source, StockMovementType::Exit);

            if ($exit === null || $this->movementFor($source, StockMovementType::Entry) !== null) {
                return null;
            }

            return StockMovement::create([
                'product_id' => $exit->product_id,
                'product_batch_id' => $exit->product_batch_id,
                'type' => StockMovementType::Entry,
                'quantity' => abs((float) $exit->quantity),
                'reason' => $reason,
                'user_id' => $user?->id,
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
            ]);
        });
    }

    /** Lote existente con ese número o uno nuevo con su vencimiento. */
    public function findOrCreateBatch(Product $product, string $batchNumber, ?CarbonInterface $expiresAt): ProductBatch
    {
        return $product->batches()->firstOrCreate(
            ['batch_number' => trim($batchNumber)],
            ['expires_at' => $expiresAt],
        );
    }

    private function createMovement(
        Product $product,
        StockMovementType $type,
        float $signedQuantity,
        string $reason,
        ?User $user,
        ?ProductBatch $batch,
        ?Model $source = null,
    ): StockMovement {
        if ($batch !== null && $batch->product_id !== $product->id) {
            throw ValidationException::withMessages(['product_batch_id' => 'El lote no pertenece al producto.']);
        }

        // Bloquea el producto para que dos salidas simultáneas no dejen stock negativo.
        Product::query()->whereKey($product->id)->lockForUpdate()->first();

        if ($signedQuantity < 0) {
            $available = $batch?->stock() ?? $product->stock();

            if ($available + $signedQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente de {$product->name}: hay {$available} {$product->unit}.",
                ]);
            }
        }

        return StockMovement::create([
            'product_id' => $product->id,
            'product_batch_id' => $batch?->id,
            'type' => $type,
            'quantity' => $signedQuantity,
            'reason' => $reason,
            'user_id' => $user?->id,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
        ]);
    }

    private function movementFor(Model $source, StockMovementType $type): ?StockMovement
    {
        return StockMovement::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('type', $type)
            ->first();
    }
}
