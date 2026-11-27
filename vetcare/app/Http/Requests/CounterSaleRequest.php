<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Product;
use Illuminate\Validation\Rule;

/**
 * Venta directa de mostrador (sin cita).
 */
class CounterSaleRequest extends MoneyRequest
{
    public const MAX_LINES = 20;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lines' => collect($this->input('lines', []))->filter(fn ($l) => is_array($l) && filled($l['product_id'] ?? null))->values()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES],
            'lines.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('active', true)],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999'],
            'discount' => ['nullable', ...self::AMOUNT],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class), 'required_with:payment_amount'],
            'payment_amount' => ['nullable', ...self::AMOUNT],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'lines' => 'productos',
            'lines.*.product_id' => 'producto',
            'lines.*.quantity' => 'cantidad',
            'discount' => 'descuento',
            'payment_method' => 'método de pago',
            'payment_amount' => 'monto pagado',
        ];
    }

    /** @return list<array{product: Product, quantity: float, batch: null}> */
    public function lines(): array
    {
        $products = Product::query()->findMany(collect($this->validated('lines'))->pluck('product_id'))->keyBy('id');

        return array_map(fn (array $line) => [
            'product' => $products[$line['product_id']],
            'quantity' => (float) $line['quantity'],
            'batch' => null,
        ], $this->validated('lines'));
    }

    /** @return array{method: PaymentMethod, amount_cents: int, reference: ?string}|null */
    public function payment(): ?array
    {
        if (! $this->filled('payment_method') || $this->cents('payment_amount') <= 0) {
            return null;
        }

        return [
            'method' => $this->enum('payment_method', PaymentMethod::class),
            'amount_cents' => $this->cents('payment_amount'),
            'reference' => $this->validated('payment_reference'),
        ];
    }
}
