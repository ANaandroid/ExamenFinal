<?php

namespace App\Http\Requests;

use App\Enums\PetSex;
use App\Enums\PetSpecies;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // PetPolicy en el controlador
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        // El cliente solo puede registrar mascotas a su nombre, sin importar lo que envíe.
        if ($user->isClient()) {
            $this->merge(['client_id' => $user->client?->id]);
        }

        // El veterinario edita los datos clínicos, pero no cambia al dueño.
        if ($user->isVeterinarian() && ! $user->isFrontDesk() && $this->route('pet')) {
            $this->merge(['client_id' => $this->route('pet')->client_id]);
        }

        $this->merge([
            'sterilized' => $this->boolean('sterilized'),
            // Solo el personal puede marcar a una mascota como fallecida.
            'deceased' => $user->isStaff() && $this->boolean('deceased'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::enum(PetSpecies::class)],
            'breed' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', Rule::enum(PetSex::class)],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'color' => ['nullable', 'string', 'max:50'],
            'sterilized' => ['boolean'],
            'deceased' => ['boolean'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * Datos para guardar en el modelo (sin el archivo de la foto).
     *
     * @return array<string, mixed>
     */
    public function petAttributes(): array
    {
        return $this->safe()->except('photo');
    }
}
