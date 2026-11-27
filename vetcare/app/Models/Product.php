<?php

namespace App\Models;

use App\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Producto del inventario. Su stock es la suma de sus movimientos.
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'unit', 'sale_price', 'min_stock', 'active'];

    protected $attributes = [
        'sale_price' => 0,
        'min_stock' => 0,
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'sale_price' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<ProductBatch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Stock actual. Usa el valor de withStock() si se cargó; si no, lo consulta.
     */
    public function stock(): float
    {
        return (float) ($this->attributes['stock'] ?? $this->movements()->sum('quantity'));
    }

    public function isLowStock(): bool
    {
        return $this->stock() <= (float) $this->min_stock;
    }

    /**
     * Agrega la columna calculada "stock".
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithStock(Builder $query): void
    {
        $query->withSum('movements as stock', 'quantity');
    }

    /**
     * Productos en o por debajo de su stock mínimo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereRaw('(select coalesce(sum(quantity), 0) from stock_movements where stock_movements.product_id = products.id) <= products.min_stock');
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** @param  Builder<self>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when(filled($term), fn (Builder $q) => $q->where('name', 'like', "%{$term}%"));
    }
}
