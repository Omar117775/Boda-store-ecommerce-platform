<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ShippingMethod;
use App\Models\User;

/**
 * The single place where an order total is computed.
 *
 * Checkout, the cart drawer and the admin all call this, so what the customer
 * sees and what is written to the database can never diverge. No client-sent
 * price, discount or total is ever read.
 */
final class PricingService
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
    ) {}

    /**
     * @return array{
     *     subtotal: float, discount_total: float, shipping_total: float,
     *     grand_total: float, coupon: ?Coupon, coupon_error: ?string,
     *     items_count: int, free_shipping_remaining: ?float
     * }
     */
    public function totalsFor(
        Cart $cart,
        ?ShippingMethod $shippingMethod = null,
        ?int $governorateId = null,
        ?User $user = null,
        ?string $phone = null,
    ): array {
        $cart->loadMissing(['items.product', 'items.variant.product', 'coupon']);

        $subtotal = round($cart->items->sum(fn ($item) => $item->line_total), 2);

        $coupon = null;
        $couponError = null;
        $discount = 0.0;

        if ($cart->coupon) {
            $result = $this->coupons->validate($cart->coupon->code, $subtotal, $user, $phone);
            $coupon = $result['coupon'];
            $couponError = $result['error'];

            if ($coupon) {
                $discount = $coupon->discountFor($subtotal);
            }
        }

        $shippingTotal = $cart->items->isEmpty()
            ? 0.0
            : $this->shipping->costFor($shippingMethod, $governorateId, $subtotal - $discount);

        $grandTotal = round(max(0, $subtotal - $discount + $shippingTotal), 2);

        return [
            'subtotal' => $subtotal,
            'discount_total' => round($discount, 2),
            'shipping_total' => round($shippingTotal, 2),
            'grand_total' => $grandTotal,
            'coupon' => $coupon,
            'coupon_error' => $couponError,
            'items_count' => (int) $cart->items->sum('quantity'),
            'free_shipping_remaining' => $this->shipping->remainingForFreeShipping($shippingMethod, $subtotal - $discount),
        ];
    }
}
