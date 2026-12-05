<?php

namespace App\Livewire\Cart;

use App\Livewire\Concerns\InteractsWithCart;
use App\Models\CartItem;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\PricingService;
use App\Services\ShippingService;
use App\Livewire\Concerns\ThrottlesActions;
use Livewire\Attributes\On;
use Livewire\Component;

class Page extends Component
{
    use ThrottlesActions;
    use InteractsWithCart;

    public string $couponCode = '';

    public ?string $couponError = null;

    public function mount(): void
    {
        $cart = $this->cart();

        if ($cart) {
            foreach (app(CartService::class)->reconcile($cart) as $notice) {
                $this->toast($notice, 'info');
            }
        }
    }

    #[On('cart-updated')]
    public function refresh(): void {}

    public function updateQuantity(int $itemId, int $quantity): void
    {
        $item = $this->findItem($itemId);

        if ($item) {
            app(CartService::class)->updateQuantity($item, $quantity);
            $this->cartChanged();
        }
    }

    public function removeItem(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item) {
            app(CartService::class)->remove($item);
            $this->cartChanged();
            $this->toast(__('cart.notices.item_removed'), 'info');
        }
    }

    public function clearCart(): void
    {
        $cart = $this->cart();

        if ($cart) {
            app(CartService::class)->clear($cart);
            $this->cartChanged();
            $this->toast(__('cart.notices.cleared'), 'info');
        }
    }

    public function applyCoupon(): void
    {
        $this->couponError = null;
        // Stops coupon codes being guessed by brute force.
        $this->throttle('coupon', 8, 60, 'couponCode');
        $cart = $this->cart();

        if (! $cart || $cart->items->isEmpty()) {
            return;
        }

        $result = app(CouponService::class)->validate(
            $this->couponCode,
            $cart->subtotal,
            auth()->user(),
            auth()->user()?->phone,
        );

        if ($result['coupon'] === null) {
            $this->couponError = $result['error'];

            return;
        }

        $cart->update(['coupon_id' => $result['coupon']->id]);
        $this->couponCode = '';
        $this->cartChanged();
        $this->toast(__('cart.coupon.applied', ['code' => $result['coupon']->code]));
    }

    public function removeCoupon(): void
    {
        $this->cart()?->update(['coupon_id' => null]);
        $this->couponError = null;
        $this->cartChanged();
    }

    private function findItem(int $itemId): ?CartItem
    {
        return $this->cart()?->items->firstWhere('id', $itemId);
    }

    public function render()
    {
        $cart = $this->cart();
        $shipping = app(ShippingService::class);

        return view('livewire.cart.page', [
            'cart' => $cart,
            'totals' => $cart
                ? app(PricingService::class)->totalsFor($cart, $shipping->defaultMethod(), null, auth()->user(), auth()->user()?->phone)
                : null,
        ]);
    }
}
