<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected array $localizable = ['governorate_name', 'shipping_method_name'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    // ---------------------------------------------------------------- relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    // ------------------------------------------------------------------ scopes

    public function scopeStatus(Builder $query, OrderStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }

    public function scopePlaced(Builder $query): Builder
    {
        return $query->whereNotNull('placed_at');
    }

    /** Orders that count towards revenue (anything not cancelled or returned). */
    public function scopeRevenueBearing(Builder $query): Builder
    {
        return $query->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]);
    }

    // ---------------------------------------------------------------- accessors

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function getItemsCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function getShippingAddressLinesAttribute(): array
    {
        return array_values(array_filter([
            $this->street_address,
            trim(collect([
                $this->building ? __('checkout.building').' '.$this->building : null,
                $this->apartment ? __('checkout.apartment').' '.$this->apartment : null,
            ])->filter()->implode(' - ')) ?: null,
            $this->landmark,
            $this->city.'، '.$this->governorate_name,
        ]));
    }

    public function getIsCancellableAttribute(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    /** Progress steps for the customer-facing tracker. */
    public function getTrackingStepsAttribute(): array
    {
        $flow = [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered];
        $currentIndex = array_search($this->status, $flow, true);

        return collect($flow)->map(fn (OrderStatus $step, int $i) => [
            'status' => $step,
            'label' => $step->label(),
            'done' => $currentIndex !== false && $i <= $currentIndex,
            'current' => $currentIndex !== false && $i === $currentIndex,
        ])->all();
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'BD-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        } while (static::withTrashed()->where('order_number', $number)->exists());

        return $number;
    }
}
