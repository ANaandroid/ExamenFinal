<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lote de un producto, con su fecha de vencimiento.
 */
class ProductBatch extends Model
{
    protected $fillable = ['product_id', 'batch_number', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stock(): float
    {
        return (float) ($this->attributes['stock'] ?? $this->movements()->sum('quantity'));
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }

    public function label(): string
    {
        return 'Lote '.$this->batch_number.($this->expires_at ? ' (vence '.$this->expires_at->format('d/m/Y').')' : '');
    }

    /** @param  Builder<self>  $query */
    public function scopeWithStock(Builder $query): void
    {
        $query->withSum('movements as stock', 'quantity');
    }

    /**
     * Lotes con unidades disponibles.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStock(Builder $query): void
    {
        $query->whereRaw('(select coalesce(sum(quantity), 0) from stock_movements where stock_movements.product_batch_id = product_batches.id) > 0');
    }

    /**
     * Lotes con stock que vencen (o ya vencieron) dentro de $days días.
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpiringWithin(Builder $query, int $days): void
    {
        $query->whereNotNull('expires_at')
            ->where('expires_at', '<=', today()->addDays($days))
            ->inStock()
            ->orderBy('expires_at');
    }
}
