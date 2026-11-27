<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Pet extends Model
{
    use HasFactory, SoftDeletes;

    public const SPECIES = [
        'perro' => 'Perro',
        'gato' => 'Gato',
        'ave' => 'Ave',
        'conejo' => 'Conejo',
        'roedor' => 'Roedor',
        'reptil' => 'Reptil',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'client_id', 'name', 'species', 'breed', 'sex', 'birth_date', 'weight',
        'color', 'sterilized', 'allergies', 'photo_path', 'notes', 'deceased',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'weight' => 'decimal:2',
            'sterilized' => 'boolean',
            'deceased' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pet $pet) {
            $pet->uuid ??= (string) Str::uuid();
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class)->latest('visit_date');
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class)->latest('applied_at');
    }

    public function getSpeciesLabelAttribute(): string
    {
        return self::SPECIES[$this->species] ?? ucfirst($this->species);
    }

    /** Edad legible, ej. "2 años 3 meses". */
    public function getAgeAttribute(): ?string
    {
        if (! $this->birth_date) {
            return null;
        }

        $diff = $this->birth_date->diff(now());

        if ($diff->y === 0) {
            return $diff->m === 1 ? '1 mes' : "{$diff->m} meses";
        }

        $years = $diff->y === 1 ? '1 año' : "{$diff->y} años";

        return $diff->m ? "{$years} {$diff->m} m" : $years;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::url($this->photo_path) : null;
    }

    /** Restringe a las mascotas que el usuario puede ver. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isClient()) {
            return $query->whereHas('client', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query;
    }
}
