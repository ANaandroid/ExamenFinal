<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entrada, salida o ajuste manual del stock de un producto.
 */
class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ProductPolicy::moveStock en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');
        $isAdjustment = $this->input('type') === StockMovementType::Adjustment->value;

        return [
            'type' => ['required', Rule::enum(StockMovementType::class)],
            // El ajuste puede ser negativo (faltante) o positivo (sobrante), pero no cero.
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'max:999999', $isAdjustment ? 'not_in:0,0.0,0.00' : 'min:0.01', 'min:-999999'],
            'reason' => ['required', 'string', 'max:255'],
            'product_batch_id' => ['nullable', 'integer', Rule::exists('product_batches', 'id')->where('product_id', $product->id)],
            'new_batch_number' => ['nullable', 'string', 'max:50', 'prohibits:product_batch_id'],
            'new_batch_expires_at' => ['nullable', 'date', 'required_with:new_batch_number'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'type' => 'tipo de movimiento',
            'quantity' => 'cantidad',
            'reason' => 'motivo',
            'product_batch_id' => 'lote',
            'new_batch_number' => 'nuevo lote',
            'new_batch_expires_at' => 'vencimiento del lote',
        ];
    }

    public function movementType(): StockMovementType
    {
        return $this->enum('type', StockMovementType::class);
    }
}
