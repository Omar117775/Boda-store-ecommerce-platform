<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    use HasFactory, HasLocalizedAttributes;

    protected array $localizable = ['name', 'description'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'base_cost' => 'decimal:2',
            'free_shipping_threshold' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Shipping cost for a governorate, falling back to the method base cost. */
    public function costFor(?int $governorateId): float
    {
        if ($governorateId !== null) {
            $rate = $this->rates->firstWhere('governorate_id', $governorateId);

            if ($rate) {
                return (float) $rate->cost;
            }
        }

        return (float) $this->base_cost;
    }

    public function estimatedDaysFor(?int $governorateId): array
    {
        $rate = $governorateId ? $this->rates->firstWhere('governorate_id', $governorateId) : null;

        return [
            $rate?->estimated_days_min ?? $this->estimated_days_min,
            $rate?->estimated_days_max ?? $this->estimated_days_max,
        ];
    }}
