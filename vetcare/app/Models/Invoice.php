<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comprobante interno (no es un comprobante electrónico de SUNAT). Un
 * comprobante anulado no se borra: queda con su motivo y quién lo anuló.
 */
class Invoice extends Model
{
    protected $fillable = [
        'series', 'number', 'client_id', 'customer_name', 'subtotal', 'discount', 'total',
        'issued_by', 'issued_at', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    /** @return HasMany<Charge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return BelongsTo<User, $this> */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Ej. "T001-00000042". */
    public function code(): string
    {
        return $this->series.'-'.str_pad((string) $this->number, 8, '0', STR_PAD_LEFT);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function paidCents(): int
    {
        $paid = $this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount');

        return Money::toCents($paid);
    }

    public function balanceCents(): int
    {
        return Money::toCents($this->total) - $this->paidCents();
    }

    public function status(): InvoiceStatus
    {
        return match (true) {
            $this->isVoided() => InvoiceStatus::Voided,
            $this->balanceCents() <= 0 => InvoiceStatus::Paid,
            $this->paidCents() > 0 => InvoiceStatus::Partial,
            default => InvoiceStatus::Pending,
        };
    }

    /** @param  Builder<self>  $query */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('voided_at');
    }
}
