<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory, HasLocalizedAttributes;

    protected array $localizable = ['description'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_discount_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCode(Builder $query, string $code): Builder
    {
        return $query->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))]);
    }

    // ------------------------------------------------------------------ checks

    public function hasStarted(): bool
    {
        return $this->starts_at === null || $this->starts_at->isPast();
    }

    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function hasReachedGlobalLimit(): bool
    {
        return $this->usage_limit !== null && $this->used_count >= $this->usage_limit;
    }

    /**
     * Per-customer limit check. Guests are tracked by phone number since
     * guest checkout does not require an account or a verified email.
     */
    public function hasReachedCustomerLimit(?int $userId, ?string $phone): bool
    {
        if ($this->usage_limit_per_customer === null) {
            return false;
        }

        if ($userId === null && blank($phone)) {
            return false;
        }

        $used = $this->usages()
            ->where(function (Builder $query) use ($userId, $phone) {
                if ($userId !== null) {
                    $query->orWhere('user_id', $userId);
                }

                if (filled($phone)) {
                    $query->orWhere('phone', $phone);
                }
            })
            ->count();

        return $used >= $this->usage_limit_per_customer;
    }

    /** Discount in EGP for a given subtotal, capped by max_discount_amount and the subtotal itself. */
    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === CouponType::Percentage
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount_amount !== null) {
            $discount = min($discount, (float) $this->max_discount_amount);
        }

        return round(min($discount, $subtotal), 2);
    }

    public function getFormattedValueAttribute(): string
    {
        return $this->type === CouponType::Percentage
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'%'
            : number_format((float) $this->value, 2).' '.__('common.currency');
    }
}
