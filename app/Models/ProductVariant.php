<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Keeps the parent's cached total correct when a variant is edited in the admin. */
    protected static function booted(): void
    {
        $sync = function (self $variant): void {
            if (! $product = $variant->product()->first()) {
                return;
            }

            $hasVariants = $product->variants()->exists();

            if ($product->has_variants !== $hasVariants) {
                $product->forceFill([
                    'has_variants' => $hasVariants,
                    'stock_quantity' => $hasVariants ? $product->stock_quantity : 0,
                ])->saveQuietly();
            }

            app(\App\Services\InventoryService::class)->syncProductStockFromVariants($product);
        };

        static::saved($sync);
        static::deleted($sync);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionValue::class, 'product_variant_values')
            ->withPivot([])
            // Options are created in display order: Width / Height / Colour,
            // not shuffled by each value's own position.
            ->orderBy('product_option_values.product_option_id');
    }

    /** Effective unit price, inheriting from the parent product when not overridden. */
    public function getEffectivePriceAttribute(): float
    {
        $base = $this->price !== null ? (float) $this->price : (float) $this->product->price;
        $sale = $this->price !== null
            ? ($this->sale_price !== null ? (float) $this->sale_price : null)
            : ($this->product->sale_price !== null ? (float) $this->product->sale_price : null);

        return ($sale !== null && $sale > 0 && $sale < $base) ? $sale : $base;
    }

    public function getBasePriceAttribute(): float
    {
        return $this->price !== null ? (float) $this->price : (float) $this->product->price;
    }

    public function getIsInStockAttribute(): bool
    {
        $product = $this->product;

        return ! $product->track_inventory || $product->allow_backorder || $this->stock_quantity > 0;
    }

    public function label(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $this->optionValues
            ->map(fn (ProductOptionValue $value) => $value->localized('value', $locale))
            ->filter()
            ->implode(' / ');
    }
}
