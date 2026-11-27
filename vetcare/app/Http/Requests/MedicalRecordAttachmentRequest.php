<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Subida de adjuntos a una consulta existente.
 */
class MedicalRecordAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // MedicalRecordPolicy::update en el controlador
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'attachments' => ['required', 'array', 'max:'.config('vetcare.attachments.max_files')],
            'attachments.*' => self::fileRules(),
        ];
    }

    /**
     * Reglas de cada archivo (también las usa MedicalRecordRequest).
     *
     * @return list<string>
     */
    public static function fileRules(): array
    {
        return [
            'file',
            'mimes:'.implode(',', config('vetcare.attachments.mimes')),
            'max:'.config('vetcare.attachments.max_kb'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['attachments.*' => 'archivo'];
    }
}
