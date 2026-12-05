<?php

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Services\CartService;

/**
 * Shared cart plumbing for the trigger, drawer and cart page so all three stay
 * in step: any component that changes the cart dispatches `cart-updated`, and
 * every component listening refreshes from the database rather than from state
 * it is holding.
 */
trait InteractsWithCart
{
    public function cart(): ?Cart
    {
        return app(CartService::class)->current(createIfMissing: false);
    }

    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    protected function cartChanged(): void
    {
        $this->dispatch('cart-updated');
    }
}
