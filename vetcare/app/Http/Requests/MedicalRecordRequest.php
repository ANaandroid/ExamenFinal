<?php

namespace App\Http\Requests;

use App\Data\PrescriptionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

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

    /** Medicamentos por receta. */
    public const MAX_PRESCRIPTION_ITEMS = 15;

    private const ITEM_FIELDS = ['medication', 'dose', 'frequency', 'duration', 'notes'];

    public function authorize(): bool
    {
        return true; // MedicalRecordPolicy en el controlador
    }

    protected function prepareForValidation(): void
    {
        // Las filas de la receta que se dejaron completamente vacías se descartan.
        $items = collect($this->input('items', []))
            ->filter(fn ($item) => is_array($item) && collect(self::ITEM_FIELDS)->contains(fn ($field) => filled($item[$field] ?? null)))
            ->values()
            ->all();

        $this->merge(['items' => $items]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
            'symptoms' => ['nullable', 'string', 'max:5000'],
            'anamnesis' => ['nullable', 'string', 'max:5000'],
            'physical_exam' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'weight' => ['nullable', 'numeric', 'gt:0', 'max:'.self::MAX_WEIGHT_KG],
            'temperature' => ['nullable', 'numeric', 'between:'.self::MIN_TEMPERATURE_C.','.self::MAX_TEMPERATURE_C],
            'heart_rate' => ['nullable', 'integer', 'between:'.self::MIN_HEART_RATE.','.self::MAX_HEART_RATE],
            'observations' => ['nullable', 'string', 'max:5000'],
            'next_visit_date' => ['nullable', 'date', 'after:today'],
            'prescription_instructions' => ['nullable', 'string', 'max:5000'],
            'items' => ['array', 'max:'.self::MAX_PRESCRIPTION_ITEMS],
            'items.*.medication' => ['required', 'string', 'max:150'],
            'items.*.dose' => ['required', 'string', 'max:100'],
            'items.*.frequency' => ['required', 'string', 'max:100'],
            'items.*.duration' => ['required', 'string', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'attachments' => ['array', 'max:'.config('vetcare.attachments.max_files')],
            'attachments.*' => MedicalRecordAttachmentRequest::fileRules(),
        ];
    }

    /**
     * Datos de la consulta (sin la receta).
     *
     * @return array<string, mixed>
     */
    public function consultationAttributes(): array
    {
        return $this->safe()->except(['items', 'prescription_instructions', 'attachments']);
    }

    /** @return list<UploadedFile> */
    public function attachments(): array
    {
        return array_values($this->file('attachments', []));
    }

    public function prescription(): PrescriptionData
    {
        return new PrescriptionData(
            instructions: $this->validated('prescription_instructions'),
            items: array_map(
                fn (array $item) => [...array_fill_keys(self::ITEM_FIELDS, null), ...$item],
                $this->validated('items', []),
            ),
        );
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'reason' => 'motivo de consulta',
            'symptoms' => 'síntomas',
            'anamnesis' => 'anamnesis',
            'physical_exam' => 'examen físico',
            'diagnosis' => 'diagnóstico',
            'treatment' => 'tratamiento',
            'weight' => 'peso',
            'temperature' => 'temperatura',
            'heart_rate' => 'frecuencia cardiaca',
            'observations' => 'observaciones',
            'next_visit_date' => 'próxima visita',
            'prescription_instructions' => 'indicaciones de la receta',
            'items.*.medication' => 'medicamento',
            'items.*.dose' => 'dosis',
            'items.*.frequency' => 'frecuencia',
            'items.*.duration' => 'duración',
            'items.*.notes' => 'notas del medicamento',
            'attachments.*' => 'archivo',
        ];
    }
}
