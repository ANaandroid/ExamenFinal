<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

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
        $disk = MedicalRecordAttachment::disk();
        $written = [];
        $created = [];

        try {
            foreach ($files as $file) {
                $path = $file->store($directory, $disk); // nombre aleatorio

                if ($path === false) {
                    throw new RuntimeException('No se pudo guardar el archivo en el disco.');
                }

                $written[] = $path;
                $created[] = $record->attachments()->create([
                    'uploaded_by' => $uploadedBy->id,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        } catch (Throwable $e) {
            // Todo o nada: no quedan registros a medias ni archivos huérfanos en el disco.
            foreach ($created as $attachment) {
                $attachment->delete();
            }
            Storage::disk($disk)->delete($written);

            throw $e;
        }

        return $created;
    }

    public function delete(MedicalRecordAttachment $attachment): void
    {
        $attachment->delete(); // el modelo borra el archivo
    }
}
