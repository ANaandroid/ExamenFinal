<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Archivo adjunto a una consulta. El archivo vive en un disco privado y se
 * borra junto con el registro.
 */
class MedicalRecordAttachment extends Model
{
    protected $fillable = ['medical_record_id', 'uploaded_by', 'original_name', 'path', 'mime_type', 'size'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(function (MedicalRecordAttachment $attachment) {
            Storage::disk(self::disk())->delete($attachment->path);
        });
    }

    public static function disk(): string
    {
        return config('vetcare.attachments.disk');
    }

    /** @return BelongsTo<MedicalRecord, $this> */
    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }
}
