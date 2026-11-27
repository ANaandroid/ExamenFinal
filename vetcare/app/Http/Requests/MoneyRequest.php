<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base para formularios con montos: los convierte a céntimos.
 */
abstract class MoneyRequest extends FormRequest
{
    /** Regla de un monto en soles con hasta 2 decimales. */
    protected const AMOUNT = ['numeric', 'min:0', 'max:999999', 'decimal:0,2'];

    public function authorize(): bool
    {
        return true; // Policy en el controlador
    }

    public function cents(string $key): int
    {
        return Money::toCents($this->validated($key) ?? 0);
    }
}
