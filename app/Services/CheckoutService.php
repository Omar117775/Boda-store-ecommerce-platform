<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Turns a cart into an order inside one database transaction.
 *
 * Guarantees:
 *  - every monetary value is recalculated here, nothing is read from the request
 *  - stock is deducted with conditional updates, so concurrent checkouts cannot oversell
 *  - product name / price / variant are snapshotted onto order_items so history
 *    stays correct when the catalogue later changes
 *  - an idempotency key prevents a double-submit creating two orders
 */
class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly CartService $carts,
    ) {}

    /**
     * @param  array{
     *     customer_name: string, customer_email: ?string, customer_phone: string,
     *     governorate_id: int, city: string, street_address: string,
     *     building: ?string, apartment: ?string, landmark: ?string,
     *     delivery_notes: ?string, shipping_method_id: int,
     *     payment_method: string, idempotency_key?: ?string
     * }  $data
     *
     * @throws ValidationException
     */
    public function place(Cart $cart, array $data, ?User $user = null): Order
    {
        // Replaying the same submit returns the original order instead of
        // duplicating it. Checked first: the first submit emptied the cart.
        if (! empty($data['idempotency_key'])) {
            $existing = Order::where('idempotency_key', $data['idempotency_key'])->first();

            if ($existing) {
                return $existing;
            }
        }

        $cart->load(['items.product', 'items.variant', 'coupon']);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.errors.empty_cart')]);
        }

        $notices = $this->carts->reconcile($cart);

        if ($notices !== []) {
            throw ValidationException::withMessages(['cart' => $notices]);
        }

        $cart->load(['items.product', 'items.variant', 'coupon']);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.errors.empty_cart')]);
        }

        $governorate = Governorate::active()->findOrFail($data['governorate_id']);
        $shippingMethod = ShippingMethod::active()->with('rates')->findOrFail($data['shipping_method_id']);

        $paymentMethod = $data['payment_method'] ?? 'cod';

        if ($paymentMethod !== 'cod') {
            // No online gateway is wired up yet; refuse rather than fake a payment.
            throw ValidationException::withMessages([
                'payment_method' => __('checkout.errors.unsupported_payment'),
            ]);
        }

        $order = DB::transaction(function () use ($cart, $data, $user, $governorate, $shippingMethod, $paymentMethod) {
            // Re-read the cart inside the transaction and lock the stock rows we touch.
            $productIds = $cart->items->pluck('product_id')->unique()->all();
            $variantIds = $cart->items->pluck('product_variant_id')->filter()->unique()->all();

            DB::table('products')->whereIn('id', $productIds)->lockForUpdate()->get();

            if ($variantIds !== []) {
                DB::table('product_variants')->whereIn('id', $variantIds)->lockForUpdate()->get();
            }

            // Serialises uses of one coupon so usage limits hold under concurrency.
            if ($cart->coupon_id) {
                Coupon::whereKey($cart->coupon_id)->lockForUpdate()->first();
            }

            $cart->load(['items.product', 'items.variant.product', 'coupon']);
            $this->inventory->assertAvailable($cart->items);

            $totals = $this->pricing->totalsFor(
                $cart,
                $shippingMethod,
                $governorate->id,
                $user,
                $data['customer_phone'],
            );

            // A coupon that became invalid between "apply" and "place" is rejected here.
            if ($cart->coupon && $totals['coupon'] === null) {
                throw ValidationException::withMessages(['coupon' => $totals['coupon_error'] ?? __('coupons.errors.invalid')]);
            }

            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $user?->id,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $paymentMethod,

                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'],

                'governorate_id' => $governorate->id,
                'governorate_name_en' => $governorate->name_en,
                'governorate_name_ar' => $governorate->name_ar,
                'city' => $data['city'],
                'street_address' => $data['street_address'],
                'building' => $data['building'] ?? null,
                'apartment' => $data['apartment'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'delivery_notes' => $data['delivery_notes'] ?? null,

                'shipping_method_id' => $shippingMethod->id,
                'shipping_method_name_en' => $shippingMethod->name_en,
                'shipping_method_name_ar' => $shippingMethod->name_ar,

                'currency' => 'EGP',
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'shipping_total' => $totals['shipping_total'],
                'grand_total' => $totals['grand_total'],

                'coupon_id' => $totals['coupon']?->id,
                'coupon_code' => $totals['coupon']?->code,

                'locale' => app()->getLocale(),
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($cart->items as $item) {
                $product = $item->product;
                $variant = $item->variant;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'sku' => $variant?->sku ?? $product->sku,
                    'product_name_en' => $product->name_en,
                    'product_name_ar' => $product->name_ar,
                    'product_slug' => $product->slug,
                    'variant_label_en' => $variant?->label('en'),
                    'variant_label_ar' => $variant?->label('ar'),
                    'image_path' => $variant?->image?->path ?? $product->primaryImage?->path,
                    'unit_price' => $item->unit_price,
                    'original_unit_price' => $item->original_unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_total,
                ]);

                $this->inventory->deduct($product, $variant, $item->quantity, $order);

                $product->increment('sales_count', $item->quantity);
            }

            if ($totals['coupon']) {
                $coupon = $totals['coupon'];

                $coupon->increment('used_count');
                $coupon->usages()->create([
                    'order_id' => $order->id,
                    'user_id' => $user?->id,
                    'email' => $data['customer_email'] ?? null,
                    'phone' => $data['customer_phone'],
                    'discount_amount' => $totals['discount_total'],
                ]);
            }

            $order->payments()->create([
                'gateway' => 'cod',
                'amount' => $totals['grand_total'],
                'currency' => 'EGP',
                'status' => PaymentStatus::Pending,
            ]);

            $order->statusHistory()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
                'note' => __('orders.history.placed'),
                'user_id' => $user?->id,
            ]);

            $this->carts->clear($cart);

            return $order->load('items');
        });

        // After commit, and never allowed to fail the order itself.
        if ($order->customer_email) {
            rescue(fn () => Mail::to($order->customer_email)->locale($order->locale)->send(new OrderPlaced($order)));
        }

        return $order;
    }

    /** Applies a status change and appends to the audit trail, releasing stock where needed. */
    public function transition(Order $order, OrderStatus $to, ?string $note = null, ?int $actorId = null): Order
    {
        return DB::transaction(function () use ($order, $to, $note, $actorId) {
            // Lock the row so a customer cancel and an admin update cannot both
            // act on the same old status and release stock twice.
            $order = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages(['status' => __('orders.errors.transition', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ])]);
            }

            if ($to->releasesStock()) {
                $this->inventory->releaseOrder(
                    $order,
                    $to === OrderStatus::Cancelled
                        ? InventoryMovementType::Cancellation
                        : InventoryMovementType::Return,
                );

                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        DB::table('products')->where('id', $item->product_id)
                            ->where('sales_count', '>=', $item->quantity)
                            ->decrement('sales_count', $item->quantity);
                    }
                }
            }

            // A cancelled order never happened: give the coupon use back.
            if ($to === OrderStatus::Cancelled && $order->coupon_id) {
                $released = CouponUsage::where('order_id', $order->id)->delete();

                if ($released > 0) {
                    Coupon::whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
                }
            }

            $timestamps = [
                OrderStatus::Confirmed->value => 'confirmed_at',
                OrderStatus::Shipped->value => 'shipped_at',
                OrderStatus::Delivered->value => 'delivered_at',
                OrderStatus::Cancelled->value => 'cancelled_at',
            ];

            $attributes = ['status' => $to];

            if (isset($timestamps[$to->value]) && $order->{$timestamps[$to->value]} === null) {
                $attributes[$timestamps[$to->value]] = now();
            }

            // Cash on delivery is settled when the parcel is handed over.
            if ($to === OrderStatus::Delivered && $order->payment_method === 'cod') {
                $attributes['payment_status'] = PaymentStatus::Paid;
                $order->payments()->where('status', PaymentStatus::Pending)->update([
                    'status' => PaymentStatus::Paid->value,
                    'paid_at' => now(),
                ]);
            }

            $order->update($attributes);

            $order->statusHistory()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'user_id' => $actorId,
            ]);

            return $order->refresh();
        });
    }
}
