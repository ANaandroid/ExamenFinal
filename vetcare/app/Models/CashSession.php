<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Apertura y cierre de la caja del día.
 */
class CashSession extends Model
{
    /** Valor de open_marker mientras la caja está abierta (único: no puede haber dos). */
    public const OPEN_MARKER = 1;

    protected $fillable = [
        'opened_by', 'opened_at', 'opening_amount', 'open_marker',
        'closed_by', 'closed_at', 'expected_amount', 'counted_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'counted_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** Efectivo que debería haber: apertura + cobros en efectivo − devoluciones en efectivo. */
    public function expectedCashCents(): int
    {
        $cash = $this->payments()->where('method', PaymentMethod::Cash)->sum('amount');

        return Money::toCents($this->opening_amount) + Money::toCents($cash);
    }

    /** Diferencia contado − esperado (en céntimos); solo al cerrar. */
    public function differenceCents(): ?int
    {
        return $this->closed_at ? Money::toCents($this->counted_amount) - Money::toCents($this->expected_amount) : null;
    }

    /** @param  Builder<self>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at');
    }
}
