<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Owns cart lifecycle: resolution (guest + authenticated), mutation and merging.
 *
 * Prices are NEVER stored on the cart. They are always derived from the product
 * / variant at read time so a price change in the admin panel is reflected
 * immediately and a client cannot influence what a line costs.
 */
class CartService
{
    public const SESSION_KEY = 'boda_cart_token';

    public function __construct(private readonly InventoryService $inventory) {}

    /** Current cart for this visitor, created on demand. */
    public function current(bool $createIfMissing = true): ?Cart
    {
        $cart = Auth::check() ? $this->userCart() : $this->guestCart();

        if ($cart === null && $createIfMissing) {
            $cart = $this->createCart();
        }

        return $cart?->load(['items.product.primaryImage', 'items.variant.optionValues', 'coupon']);
    }

    private function userCart(): ?Cart
    {
        return Cart::where('user_id', Auth::id())->latest('id')->first();
    }

    private function guestCart(): ?Cart
    {
        $token = session(self::SESSION_KEY);

        return $token ? Cart::whereNull('user_id')->where('session_token', $token)->first() : null;
    }

    private function createCart(): Cart
    {
        if (Auth::check()) {
            return Cart::create([
                'user_id' => Auth::id(),
                'last_activity_at' => now(),
            ]);
        }

        $token = (string) Str::uuid();
        session([self::SESSION_KEY => $token]);

        return Cart::create([
            'session_token' => $token,
            'last_activity_at' => now(),
        ]);
    }

    /**
     * Merge the guest cart into the user's cart on login, summing quantities
     * and respecting available stock.
     */
    public function mergeGuestCartInto(int $userId): void
    {
        $token = session(self::SESSION_KEY);

        if (! $token) {
            return;
        }

        $guestCart = Cart::whereNull('user_id')->where('session_token', $token)->with('items')->first();

        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $userId) {
            $userCart = Cart::where('user_id', $userId)->latest('id')->first();

            if (! $userCart) {
                $guestCart->update([
                    'user_id' => $userId,
                    'session_token' => null,
                    'last_activity_at' => now(),
                ]);

                return;
            }

            foreach ($guestCart->items as $item) {
                $existing = $userCart->items()
                    ->where('product_id', $item->product_id)
                    ->where('product_variant_id', $item->product_variant_id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => $this->clampToStock($item->product, $item->variant, $existing->quantity + $item->quantity),
                    ]);
                } else {
                    $userCart->items()->create([
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'quantity' => $item->quantity,
                    ]);
                }
            }

            if ($guestCart->coupon_id && ! $userCart->coupon_id) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });

        session()->forget(self::SESSION_KEY);
    }

    /**
     * Add a product (optionally a variant) to the cart.
     *
     * @throws \RuntimeException when the selection is invalid or out of stock
     */
    public function add(Product $product, ?ProductVariant $variant, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);

        if (! $product->is_active) {
            throw new \RuntimeException(__('cart.errors.unavailable'));
        }

        if ($product->has_variants && $variant === null) {
            throw new \RuntimeException(__('cart.errors.select_options'));
        }

        if ($variant !== null && ($variant->product_id !== $product->id || ! $variant->is_active)) {
            throw new \RuntimeException(__('cart.errors.invalid_variant'));
        }

        $cart = $this->current();
        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        $desired = ($existing?->quantity ?? 0) + $quantity;
        $allowed = $this->clampToStock($product, $variant, $desired);

        if ($allowed < 1) {
            throw new \RuntimeException(__('cart.errors.out_of_stock'));
        }

        if ($existing) {
            $existing->update(['quantity' => $allowed]);
            $item = $existing;
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $allowed,
            ]);
        }

        $cart->update(['last_activity_at' => now()]);

        if ($allowed < $desired) {
            throw new \RuntimeException(__('cart.errors.stock_limited', ['count' => $allowed]));
        }

        return $item;
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity < 1) {
            $this->remove($item);

            return;
        }

        $item->update([
            'quantity' => $this->clampToStock($item->product, $item->variant, $quantity),
        ]);

        $item->cart->update(['last_activity_at' => now()]);
    }

    public function remove(CartItem $item): void
    {
        $cart = $item->cart;
        $item->delete();
        $cart->update(['last_activity_at' => now()]);
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null, 'last_activity_at' => now()]);
    }

    /**
     * Drop lines that are no longer purchasable and trim quantities that exceed
     * current stock. Returns human-readable notices about what changed.
     *
     * @return array<int, string>
     */
    public function reconcile(Cart $cart): array
    {
        $notices = [];

        foreach ($cart->items as $item) {
            $product = $item->product;

            if (! $product || ! $product->is_active || ($item->product_variant_id && ! $item->variant?->is_active)) {
                $notices[] = __('cart.notices.removed', ['name' => $product?->name ?? '—']);
                $item->delete();

                continue;
            }

            $allowed = $this->clampToStock($product, $item->variant, $item->quantity);

            if ($allowed === 0) {
                $notices[] = __('cart.notices.removed_out_of_stock', ['name' => $product->name]);
                $item->delete();
            } elseif ($allowed < $item->quantity) {
                $notices[] = __('cart.notices.quantity_reduced', ['name' => $product->name, 'count' => $allowed]);
                $item->update(['quantity' => $allowed]);
            }
        }

        if ($notices !== []) {
            $cart->load('items');
        }

        return $notices;
    }

    private function clampToStock(Product $product, ?ProductVariant $variant, int $quantity): int
    {
        $available = $this->inventory->availableFor($product, $variant);

        return (int) max(0, min($quantity, $available));
    }
}
