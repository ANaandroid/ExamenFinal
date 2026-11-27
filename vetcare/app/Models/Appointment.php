<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pendiente';
    public const STATUS_CONFIRMED = 'confirmada';
    public const STATUS_DONE = 'atendida';
    public const STATUS_CANCELLED = 'cancelada';
    public const STATUS_NO_SHOW = 'no_asistio';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pendiente',
        self::STATUS_CONFIRMED => 'Confirmada',
        self::STATUS_DONE => 'Atendida',
        self::STATUS_CANCELLED => 'Cancelada',
        self::STATUS_NO_SHOW => 'No asistió',
    ];

    /** Estados que ocupan un espacio en la agenda. */
    public const BLOCKING_STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_DONE];

    protected $fillable = [
        'pet_id', 'veterinarian_id', 'service_id', 'created_by', 'starts_at', 'ends_at',
        'status', 'reason', 'notes', 'price', 'cancellation_reason', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'decimal:2',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Clases de Tailwind para la etiqueta del estado. */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-yellow-100 text-yellow-800',
            self::STATUS_CONFIRMED => 'bg-blue-100 text-blue-800',
            self::STATUS_DONE => 'bg-green-100 text-green-800',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED])
            && $this->starts_at->isFuture();
    }

    /** Citas que ocupan la agenda y se cruzan con el rango [start, end). */
    public function scopeOverlapping(Builder $query, int $veterinarianId, CarbonInterface $start, CarbonInterface $end, ?int $ignoreId = null): Builder
    {
        return $query->where('veterinarian_id', $veterinarianId)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId));
    }

    /** Restringe a las citas que el usuario puede ver. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isClient()) {
            return $query->whereHas('pet.client', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query;
    }
}
