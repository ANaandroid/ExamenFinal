<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de la consulta que el veterinario registra en la historia clínica.
 */
class MedicalRecordRequest extends FormRequest
{
    /** Rangos fisiológicos aceptados (evitan errores de tipeo). */
    private const MAX_WEIGHT_KG = 999;

    private const MIN_TEMPERATURE_C = 30;

    private const MAX_TEMPERATURE_C = 45;

    private const MIN_HEART_RATE = 20;

    private const MAX_HEART_RATE = 400;

    public function authorize(): bool
    {
        return true; // MedicalRecordPolicy en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
            'symptoms' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'weight' => ['nullable', 'numeric', 'gt:0', 'max:'.self::MAX_WEIGHT_KG],
            'temperature' => ['nullable', 'numeric', 'between:'.self::MIN_TEMPERATURE_C.','.self::MAX_TEMPERATURE_C],
            'heart_rate' => ['nullable', 'integer', 'between:'.self::MIN_HEART_RATE.','.self::MAX_HEART_RATE],
            'observations' => ['nullable', 'string', 'max:5000'],
            'next_visit_date' => ['nullable', 'date', 'after:today'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'reason' => 'motivo de consulta',
            'symptoms' => 'síntomas',
            'diagnosis' => 'diagnóstico',
            'treatment' => 'tratamiento',
            'weight' => 'peso',
            'temperature' => 'temperatura',
            'heart_rate' => 'frecuencia cardiaca',
            'observations' => 'observaciones',
            'next_visit_date' => 'próxima visita',
        ];
    }
}
