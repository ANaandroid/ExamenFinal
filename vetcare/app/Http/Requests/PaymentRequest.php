<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class PaymentRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', ...self::AMOUNT, 'gt:0'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['method' => 'método de pago', 'amount' => 'monto', 'reference' => 'n.º de operación'];
    }

    public function method(): PaymentMethod
    {
        return $this->enum('method', PaymentMethod::class);
    }
}
