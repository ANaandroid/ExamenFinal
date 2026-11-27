<?php

namespace App\Models;

use Database\Factories\MedicalRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Entrada de la historia clínica (una por cada consulta atendida), en formato
 * SOAP: Subjetivo, Objetivo, Evaluación y Plan (ver App\Enums\SoapSection).
 */
class MedicalRecord extends Model
{
    /** @use HasFactory<MedicalRecordFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id', 'veterinarian_id', 'appointment_id', 'visit_date',
        // S: subjetivo
        'reason', 'symptoms', 'anamnesis',
        // O: objetivo
        'weight', 'temperature', 'heart_rate', 'physical_exam',
        // A: evaluación
        'diagnosis',
        // P: plan (la receta está en Prescription)
        'treatment', 'observations', 'next_visit_date',
    ];

    protected static function booted(): void
    {
        // Uno por uno, para que cada adjunto borre su archivo del disco.
        static::deleting(function (MedicalRecord $record) {
            $record->attachments()->get()->each->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'visit_date' => 'datetime',
            'next_visit_date' => 'date',
            'weight' => 'decimal:2',
            'temperature' => 'decimal:1',
            'heart_rate' => 'integer',
        ];
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    /** @return BelongsTo<Veterinarian, $this> */
    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(Veterinarian::class);
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function isAuthoredBy(User $user): bool
    {
        return $this->veterinarian?->user_id === $user->id;
    }

    /** @return HasMany<MedicalRecordAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(MedicalRecordAttachment::class)->orderBy('id')->chaperone();
    }

    /** @return HasOne<Prescription, $this> */
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }
}
