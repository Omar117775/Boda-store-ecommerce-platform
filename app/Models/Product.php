<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected array $localizable = ['name', 'short_description', 'description', 'meta_title', 'meta_description'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'rating_avg' => 'decimal:2',
            'track_inventory' => 'boolean',
            'has_variants' => 'boolean',
            'allow_backorder' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_best_seller' => 'boolean',
            'is_new_arrival' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A deleted product must not linger in anyone's cart.
        static::deleted(fn (self $product) => CartItem::where('product_id', $product->id)->delete());
    }

    // ---------------------------------------------------------------- relations

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany([
            'is_primary' => 'max',
            'sort_order' => 'min',
        ]);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    // ------------------------------------------------------------------ scopes

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeInStock(Builder $query): Builder
    {
        // stock_quantity is kept equal to the active variants' total.
        return $query->where(function (Builder $q) {
            $q->where('track_inventory', false)
                ->orWhere('allow_backorder', true)
                ->orWhere('stock_quantity', '>', 0);
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where('name_en', 'like', $like)
                ->orWhere('name_ar', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('short_description_en', 'like', $like)
                ->orWhere('short_description_ar', 'like', $like);
        });
    }

    // ---------------------------------------------------------------- accessors

    /** Effective unit price in EGP (sale price when present and lower). */
    public function getEffectivePriceAttribute(): float
    {
        $sale = $this->sale_price !== null ? (float) $this->sale_price : null;
        $price = (float) $this->price;

        return ($sale !== null && $sale > 0 && $sale < $price) ? $sale : $price;
    }

    public function getIsOnSaleAttribute(): bool
    {
        return $this->effective_price < (float) $this->price;
    }

    public function getDiscountPercentageAttribute(): int
    {
        if (! $this->is_on_sale || (float) $this->price <= 0) {
            return 0;
        }

        return (int) round((((float) $this->price - $this->effective_price) / (float) $this->price) * 100);
    }

    /** Total sellable stock across the product or its variants. */
    public function getAvailableStockAttribute(): int
    {
        if (! $this->track_inventory) {
            return PHP_INT_MAX;
        }

        return (int) $this->stock_quantity;
    }

    public function getIsInStockAttribute(): bool
    {
        return ! $this->track_inventory || $this->allow_backorder || $this->available_stock > 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->track_inventory
            && ! $this->allow_backorder
            && $this->available_stock > 0
            && $this->available_stock <= $this->low_stock_threshold;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getUrlAttribute(): string
    {
        return route('products.show', ['product' => $this->slug]);
    }

    // ------------------------------------------------------------------ methods

    /** Recalculates the cached review aggregates from approved reviews. */
    public function refreshReviewAggregates(): void
    {
        $stats = $this->reviews()
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
            ->first();

        $this->forceFill([
            'reviews_count' => (int) $stats->total,
            'rating_avg' => round((float) $stats->average, 2),
        ])->saveQuietly();
    }

    public function incrementViews(): void
    {
        DB::table($this->getTable())->where('id', $this->getKey())->increment('views_count');
    }
}
