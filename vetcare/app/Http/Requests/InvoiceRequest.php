<?php

namespace App\Http\Requests;

/**
 * Agrupar cargos pendientes de un cliente en un comprobante.
 */
class InvoiceRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'charge_ids' => ['required', 'array', 'min:1'],
            'charge_ids.*' => ['integer', 'distinct'],
            'discount' => ['nullable', ...self::AMOUNT],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['charge_ids' => 'cargos', 'discount' => 'descuento'];
    }

    /** @return list<int> */
    public function chargeIds(): array
    {
        return array_map('intval', $this->validated('charge_ids'));
    }
}
