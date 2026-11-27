<?php

namespace App\Models;

use App\Enums\PetSex;
use App\Enums\PetSpecies;
use Database\Factories\PetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Pet extends Model
{
    /** @use HasFactory<PetFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id', 'name', 'species', 'breed', 'sex', 'birth_date', 'weight',
        'color', 'sterilized', 'allergies', 'photo_path', 'notes', 'deceased',
    ];

    protected function casts(): array
    {
        return [
            'species' => PetSpecies::class,
            'sex' => PetSex::class,
            'birth_date' => 'date',
            'weight' => 'decimal:2',
            'sterilized' => 'boolean',
            'deceased' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Identificador público (para el código QR de la mascota).
        static::creating(function (Pet $pet) {
            $pet->uuid ??= (string) Str::uuid();
        });
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<MedicalRecord, $this> */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class)->latest('visit_date');
    }

    /** @return HasMany<Vaccination, $this> */
    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class)->latest('applied_at');
    }

    /**
     * Peso registrado en cada consulta, de la más antigua a la más reciente
     * (para la curva de peso). Usa las consultas ya cargadas si las hay.
     *
     * @return SupportCollection<int, array{date: string, weight: float}>
     */
    public function weightHistory(): SupportCollection
    {
        return $this->medicalRecords
            ->whereNotNull('weight')
            ->sortBy('visit_date')
            ->map(fn (MedicalRecord $record) => [
                'date' => $record->visit_date->format('d/m/Y'),
                'weight' => (float) $record->weight,
            ])
            ->values()
            ->toBase();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->client?->user_id === $user->id;
    }

    /**
     * Edad legible, ej. "2 años 3 m" u "8 meses".
     *
     * @return Attribute<?string, never>
     */
    protected function age(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->birth_date) {
                return null;
            }

            $diff = $this->birth_date->diff(now());

            if ($diff->y === 0) {
                return $diff->m === 1 ? '1 mes' : "{$diff->m} meses";
            }

            $years = $diff->y === 1 ? '1 año' : "{$diff->y} años";

            return $diff->m ? "{$years} {$diff->m} m" : $years;
        });
    }

    /** @return Attribute<?string, never> */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null);
    }

    /**
     * Restringe a las mascotas que el usuario puede ver.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isClient()) {
            $query->whereHas('client', fn (Builder $q) => $q->where('user_id', $user->id));
        }
    }

    /**
     * Busca por nombre, raza o datos del dueño.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('breed', 'like', "%{$term}%")
            ->orWhereHas('client', fn (Builder $c) => $c->search($term)));
    }

    /** @param  Builder<self>  $query */
    public function scopeAlive(Builder $query): void
    {
        $query->where('deceased', false);
    }
}
