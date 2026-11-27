<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Guarda los archivos de una consulta en el disco privado.
 */
class MedicalRecordAttachmentService
{
    /**
     * @param  list<UploadedFile>  $files  archivos ya validados
     * @return list<MedicalRecordAttachment>
     */
    public function store(MedicalRecord $record, array $files, User $uploadedBy): array
    {
        $directory = config('vetcare.attachments.directory').'/'.$record->id;

        return array_map(fn (UploadedFile $file) => $record->attachments()->create([
            'uploaded_by' => $uploadedBy->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $file->store($directory, MedicalRecordAttachment::disk()), // nombre aleatorio
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]), $files);
    }

    public function delete(MedicalRecordAttachment $attachment): void
    {
        $attachment->delete(); // el modelo borra el archivo
    }
}
