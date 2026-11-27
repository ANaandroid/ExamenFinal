<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // AppointmentPolicy::changeStatus en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'cancellation_reason' => [
                'nullable',
                Rule::requiredIf($this->input('status') === AppointmentStatus::Cancelled->value),
                'string',
                'max:255',
            ],
        ];
    }

    public function status(): AppointmentStatus
    {
        return $this->enum('status', AppointmentStatus::class);
    }
}
