<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rango de fechas que pide FullCalendar al cambiar de semana o de mes.
 */
class CalendarEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el listado se filtra con Appointment::visibleTo()
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'veterinarian_id' => ['nullable', 'integer'],
        ];
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('start'));
    }

    public function end(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('end'));
    }

    public function veterinarianId(): ?int
    {
        return $this->integer('veterinarian_id') ?: null;
    }
}
