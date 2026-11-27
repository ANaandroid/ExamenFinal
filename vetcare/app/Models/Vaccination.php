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
        'pet_id', 'veterinarian_id', 'product_id', 'product_batch_id', 'type', 'name', 'batch_number',
        'applied_at', 'next_dose_at', 'superseded_at', 'notes', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => VaccinationType::class,
            'applied_at' => 'date',
            'next_dose_at' => 'date',
            'superseded_at' => 'datetime',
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

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function isAppliedBy(User $user): bool
    {
        return $this->veterinarian?->user_id === $user->id;
    }

    /** Ya se aplicó una dosis posterior de la misma vacuna. */
    public function isSuperseded(): bool
    {
        return $this->superseded_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isSuperseded() && ($this->next_dose_at?->isPast() ?? false);
    }

    public function isDueWithin(int $days): bool
    {
        return ! $this->isSuperseded()
            && $this->next_dose_at !== null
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
        $query->whereNull('superseded_at')
            ->whereBetween('next_dose_at', [today(), today()->addDays($days)])
            ->orderBy('next_dose_at');
    }
}
