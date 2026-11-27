<?php

namespace App\Http\Requests;

use App\Data\AppointmentData;
use App\Models\Pet;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos para reservar o reprogramar una cita. La disponibilidad del horario
 * se valida en AppointmentBookingService (dentro de una transacción).
 */
class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La autorización se hace con AppointmentPolicy en el controlador.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pet_id' => ['required', 'integer', Rule::exists('pets', 'id')->whereNull('deleted_at')],
            'veterinarian_id' => ['required', 'integer', Rule::exists('veterinarians', 'id')->where('active', true)],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('pet_id')) {
                    return;
                }

                // Un cliente solo puede reservar para sus propias mascotas.
                $petIsVisible = Pet::query()->visibleTo($this->user())->whereKey($this->integer('pet_id'))->exists();

                if (! $petIsVisible) {
                    $validator->errors()->add('pet_id', 'La mascota seleccionada no es válida.');
                }
            },
        ];
    }

    public function toData(): AppointmentData
    {
        return new AppointmentData(
            petId: $this->integer('pet_id'),
            veterinarianId: $this->integer('veterinarian_id'),
            serviceId: $this->integer('service_id'),
            startsAt: CarbonImmutable::createFromFormat('Y-m-d H:i', $this->string('date').' '.$this->string('time'))->startOfMinute(),
            reason: $this->input('reason'),
            notes: $this->input('notes'),
        );
    }
}
