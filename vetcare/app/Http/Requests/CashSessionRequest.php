<?php

namespace App\Http\Requests;

class CashSessionRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->routeIs('cash.close')
            ? ['counted_amount' => ['required', ...self::AMOUNT], 'notes' => ['nullable', 'string', 'max:1000']]
            : ['opening_amount' => ['required', ...self::AMOUNT]];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['opening_amount' => 'monto de apertura', 'counted_amount' => 'efectivo contado'];
    }
}
