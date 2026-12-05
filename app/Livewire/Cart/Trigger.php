<?php

namespace App\Livewire\Cart;

use App\Livewire\Concerns\InteractsWithCart;
use Livewire\Attributes\On;
use Livewire\Component;

class Trigger extends Component
{
    use InteractsWithCart;

    public int $count = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('cart-updated')]
    public function refreshCount(): void
    {
        $this->count = (int) ($this->cart()?->items_count ?? 0);
    }

    public function render()
    {
        return view('livewire.cart.trigger');
    }
}
