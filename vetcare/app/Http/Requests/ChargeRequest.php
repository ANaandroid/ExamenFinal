<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Producto usado o vendido que se agrega a la cuenta de un cliente.
 */
class ChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ChargePolicy en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $client = $this->route('client');

        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('active', true)],
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999'],
            'pet_id' => ['nullable', 'integer', Rule::exists('pets', 'id')->where('client_id', $client->id)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['product_id' => 'producto', 'quantity' => 'cantidad', 'pet_id' => 'mascota'];
    }
}
