<?php

namespace App\Http\Requests;

use App\Models\Pet;
use App\Models\Service;
use App\Models\Veterinarian;
use App\Services\AppointmentScheduler;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la autorización se hace con AppointmentPolicy en el controlador
    }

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

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pet = Pet::visibleTo($this->user())->find($this->integer('pet_id'));
                if (! $pet) {
                    $validator->errors()->add('pet_id', 'La mascota seleccionada no es válida.');

                    return;
                }

                $error = app(AppointmentScheduler::class)->validate(
                    Veterinarian::findOrFail($this->integer('veterinarian_id')),
                    $pet->id,
                    $this->startsAt(),
                    Service::findOrFail($this->integer('service_id')),
                    $this->route('appointment')?->id,
                );

                if ($error) {
                    $validator->errors()->add('time', $error);
                }
            },
        ];
    }

    public function startsAt(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('time'))->startOfMinute();
    }
}
