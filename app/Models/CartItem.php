<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Server-side unit price; never trusts any client-submitted value. */
    public function getUnitPriceAttribute(): float
    {
        return $this->variant
            ? $this->variant->effective_price
            : (float) $this->product->effective_price;
    }

    public function getOriginalUnitPriceAttribute(): float
    {
        return $this->variant
            ? $this->variant->base_price
            : (float) $this->product->price;
    }

    public function getLineTotalAttribute(): float
    {
        return round($this->unit_price * $this->quantity, 2);
    }

    public function getAvailableStockAttribute(): int
    {
        $product = $this->product;

        if (! $product->track_inventory || $product->allow_backorder) {
            return PHP_INT_MAX;
        }

        return (int) ($this->variant?->stock_quantity ?? $product->stock_quantity);
    }}
