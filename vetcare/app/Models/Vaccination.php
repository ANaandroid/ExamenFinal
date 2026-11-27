<?php

namespace App\Models;

use App\Enums\VaccinationType;
use Database\Factories\VaccinationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vaccination extends Model
{
    /** @use HasFactory<VaccinationFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id', 'veterinarian_id', 'type', 'name', 'batch_number',
        'applied_at', 'next_dose_at', 'notes', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => VaccinationType::class,
            'applied_at' => 'date',
            'next_dose_at' => 'date',
            'reminder_sent_at' => 'datetime',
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

    public function isOverdue(): bool
    {
        return $this->next_dose_at?->isPast() ?? false;
    }

    public function isDueWithin(int $days): bool
    {
        return $this->next_dose_at !== null
            && $this->next_dose_at->isFuture()
            && $this->next_dose_at->lte(today()->addDays($days));
    }

    /**
     * Próximas dosis dentro de los siguientes $days días.
     *
     * @param  Builder<self>  $query
     */
    public function scopeDueWithin(Builder $query, int $days): void
    {
        $query->whereBetween('next_dose_at', [today(), today()->addDays($days)])
            ->orderBy('next_dose_at');
    }
}
