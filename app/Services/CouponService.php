<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;

/**
 * Coupon validation. Every rule is checked here and again inside the checkout
 * transaction, so a coupon that expires or hits its limit between "apply" and
 * "place order" cannot slip through.
 */
class CouponService
{
    /**
     * @return array{coupon: ?Coupon, error: ?string}
     */
    public function validate(?string $code, float $subtotal, ?User $user = null, ?string $phone = null): array
    {
        $code = trim((string) $code);

        if ($code === '') {
            return ['coupon' => null, 'error' => __('coupons.errors.required')];
        }

        $coupon = Coupon::code($code)->first();

        if (! $coupon || ! $coupon->is_active) {
            return ['coupon' => null, 'error' => __('coupons.errors.invalid')];
        }

        if (! $coupon->hasStarted()) {
            return ['coupon' => null, 'error' => __('coupons.errors.not_started')];
        }

        if ($coupon->hasExpired()) {
            return ['coupon' => null, 'error' => __('coupons.errors.expired')];
        }

        if ($coupon->hasReachedGlobalLimit()) {
            return ['coupon' => null, 'error' => __('coupons.errors.limit_reached')];
        }

        if ($coupon->hasReachedCustomerLimit($user?->id, $phone)) {
            return ['coupon' => null, 'error' => __('coupons.errors.customer_limit_reached')];
        }

        if ($coupon->min_order_amount !== null && $subtotal < (float) $coupon->min_order_amount) {
            return [
                'coupon' => null,
                'error' => __('coupons.errors.min_order', [
                    'amount' => number_format((float) $coupon->min_order_amount, 2).' '.__('common.currency'),
                ]),
            ];
        }

        return ['coupon' => $coupon, 'error' => null];
    }

    public function isStillValid(Coupon $coupon, float $subtotal, ?User $user = null, ?string $phone = null): bool
    {
        return $this->validate($coupon->code, $subtotal, $user, $phone)['coupon'] !== null;
    }
}
