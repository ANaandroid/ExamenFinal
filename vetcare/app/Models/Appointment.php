<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\WaitingRoomColumn;
use Carbon\CarbonInterface;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id', 'veterinarian_id', 'service_id', 'created_by', 'starts_at', 'ends_at',
        'status', 'checked_in_at', 'consultation_started_at', 'reason', 'notes', 'price', 'cancellation_reason', 'reminder_sent_at',
    ];

    protected $attributes = [
        'status' => AppointmentStatus::Pending->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'decimal:2',
            'reminder_sent_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'consultation_started_at' => 'datetime',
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

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasOne<MedicalRecord, $this> */
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    /** Columna del tablero de la sala de espera. */
    public function waitingRoomColumn(): WaitingRoomColumn
    {
        return match (true) {
            $this->status === AppointmentStatus::Completed => WaitingRoomColumn::Done,
            $this->consultation_started_at !== null => WaitingRoomColumn::InConsultation,
            $this->checked_in_at !== null => WaitingRoomColumn::Waiting,
            default => WaitingRoomColumn::Expected,
        };
    }

    /** Minutos de espera: desde la llegada hasta el inicio de la consulta (o hasta ahora). */
    public function waitingMinutes(): ?int
    {
        if ($this->checked_in_at === null) {
            return null;
        }

        return (int) $this->checked_in_at->diffInMinutes($this->consultation_started_at ?? now());
    }

    /** Pendiente o confirmada y todavía no ha pasado. */
    public function isUpcomingAndOpen(): bool
    {
        return $this->status->isOpen() && $this->starts_at->isFuture();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->pet?->isOwnedBy($user) ?? false;
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->veterinarian?->user_id === $user->id;
    }

    /**
     * Citas que ocupan un espacio en la agenda.
     *
     * @param  Builder<self>  $query
     */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', AppointmentStatus::blocking());
    }

    /**
     * Citas que se cruzan con el rango [start, end).
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /** @param  Builder<self>  $query */
    public function scopeForVeterinarian(Builder $query, Veterinarian|int|null $veterinarian): void
    {
        $query->when($veterinarian, fn (Builder $q) => $q->where(
            'veterinarian_id',
            $veterinarian instanceof Veterinarian ? $veterinarian->id : $veterinarian,
        ));
    }

    /** @param  Builder<self>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>=', now())
            ->whereIn('status', AppointmentStatus::open())
            ->orderBy('starts_at');
    }

    /**
     * Restringe a las citas que el usuario puede ver.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isClient()) {
            $query->whereHas('pet.client', fn (Builder $q) => $q->where('user_id', $user->id));
        }
    }

    /**
     * Busca por nombre de la mascota o datos del dueño.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->whereHas('pet', fn (Builder $p) => $p->where(fn (Builder $w) => $w
            ->where('name', 'like', "%{$term}%")
            ->orWhereHas('client', fn (Builder $c) => $c->search($term))));
    }
}
