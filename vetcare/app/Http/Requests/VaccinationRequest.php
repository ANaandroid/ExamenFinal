<?php

namespace App\Http\Requests;

use App\Enums\ProductType;
use App\Enums\VaccinationType;
use App\Models\Product;
use App\Models\ProductBatch;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dosis de vacuna o desparasitación para el carnet de la mascota.
 */
class VaccinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // VaccinationPolicy en el controlador
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['final_dose' => $this->boolean('final_dose')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(VaccinationType::class)],
            'name' => ['required', 'string', 'max:100'],
            'batch_number' => ['nullable', 'string', 'max:50'],
            'applied_at' => ['required', 'date', 'before_or_equal:today'],
            'next_dose_at' => ['nullable', 'date', 'after:applied_at', 'prohibited_if_accepted:final_dose'],
            'final_dose' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // Producto del inventario usado (solo al registrar; descuenta 1 unidad).
            'product_id' => [
                Rule::excludeIf($this->route('vaccination') !== null),
                'nullable', 'integer',
                Rule::exists('products', 'id')->where('active', true)->whereIn('type', array_map(fn (ProductType $t) => $t->value, ProductType::applicable())),
            ],
            'product_batch_id' => [
                Rule::excludeIf($this->route('vaccination') !== null),
                'nullable', 'integer',
                Rule::exists('product_batches', 'id')->where('product_id', $this->integer('product_id')),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'type' => 'tipo',
            'name' => 'nombre',
            'batch_number' => 'lote',
            'applied_at' => 'fecha de aplicación',
            'next_dose_at' => 'próxima dosis',
            'final_dose' => 'dosis final',
            'notes' => 'notas',
            'product_id' => 'producto',
            'product_batch_id' => 'lote',
        ];
    }

    /**
     * Datos para el modelo. La próxima dosis queda en null cuando se debe
     * calcular (ver VaccinationService).
     *
     * @return array<string, mixed>
     */
    public function vaccinationAttributes(): array
    {
        return $this->safe()->except(['final_dose', 'next_dose_at', 'product_id', 'product_batch_id']) + [
            'next_dose_at' => $this->filled('next_dose_at') ? CarbonImmutable::parse($this->validated('next_dose_at')) : null,
        ];
    }

    public function product(): ?Product
    {
        return $this->validated('product_id') ? Product::find($this->validated('product_id')) : null;
    }

    public function batch(): ?ProductBatch
    {
        return $this->validated('product_batch_id') ? ProductBatch::find($this->validated('product_batch_id')) : null;
    }

    /** Sin refuerzo: no se calcula la próxima dosis. */
    public function isFinalDose(): bool
    {
        return $this->boolean('final_dose');
    }
}
