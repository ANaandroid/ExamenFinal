<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vaccination extends Model
{
    use HasFactory;

    protected $fillable = [
        'pet_id', 'veterinarian_id', 'type', 'name', 'batch_number',
        'applied_at', 'next_dose_at', 'notes', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'date',
            'next_dose_at' => 'date',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(Veterinarian::class);
    }

    /** Próximas dosis dentro de los siguientes $days días. */
    public function scopeDueWithin(Builder $query, int $days): Builder
    {
        return $query->whereBetween('next_dose_at', [today(), today()->addDays($days)]);
    }
}
