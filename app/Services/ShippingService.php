<?php

namespace App\Services;

use App\Models\Governorate;
use App\Models\ShippingMethod;
use Illuminate\Support\Collection;

/**
 * Shipping costs are resolved from the database (method base cost, overridden
 * by a per-governorate rate) — never hardcoded in the frontend.
 */
class ShippingService
{
    public function methods(): Collection
    {
        return ShippingMethod::active()
            ->with('rates')
            ->orderBy('sort_order')
            ->get();
    }

    public function governorates(): Collection
    {
        return Governorate::active()->orderBy('sort_order')->orderBy('name_ar')->get();
    }

    public function defaultMethod(): ?ShippingMethod
    {
        return $this->methods()->first();
    }

    /**
     * Shipping cost in EGP for a subtotal / destination.
     * Each method owns its free-shipping threshold; none means never free.
     */
    public function costFor(?ShippingMethod $method, ?int $governorateId, float $subtotal): float
    {
        if (! $method) {
            return 0.0;
        }

        $threshold = (float) ($method->free_shipping_threshold ?? 0);

        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0.0;
        }

        $method->loadMissing('rates');

        return round($method->costFor($governorateId), 2);
    }

    /** @return array{0: int, 1: int} */
    public function estimatedDays(?ShippingMethod $method, ?int $governorateId): array
    {
        if (! $method) {
            return [0, 0];
        }

        $method->loadMissing('rates');

        return $method->estimatedDaysFor($governorateId);
    }

    /** Amount still needed to qualify for free shipping, or null when not applicable. */
    public function remainingForFreeShipping(?ShippingMethod $method, float $subtotal): ?float
    {
        $threshold = (float) ($method?->free_shipping_threshold ?? 0);

        if ($threshold <= 0 || $subtotal >= $threshold) {
            return null;
        }

        return round($threshold - $subtotal, 2);
    }
}
