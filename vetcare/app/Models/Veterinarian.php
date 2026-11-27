<?php

namespace App\Models;

use Database\Factories\VeterinarianFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Perfil profesional de un usuario con rol "veterinario".
 */
class Veterinarian extends Model
{
    /** @use HasFactory<VeterinarianFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'license_number', 'specialty', 'color', 'active'];

    /** Valores por defecto (iguales a los de la migración) para el modelo en memoria. */
    protected $attributes = [
        'color' => '#4f46e5',
        'active' => true,
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Schedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class)->orderBy('day_of_week')->orderBy('start_time');
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->user->name);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
