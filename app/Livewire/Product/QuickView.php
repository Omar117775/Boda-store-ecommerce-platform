<?php

namespace App\Livewire\Product;

use App\Models\Product;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class QuickView extends Component
{
    #[Locked]
    public ?int $productId = null;

    #[On('open-quick-view')]
    public function show(string $slug): void
    {
        $this->productId = Product::active()->where('slug', $slug)->value('id');
    }

    public function close(): void
    {
        $this->productId = null;
    }

    public function render()
    {
        return view('livewire.product.quick-view', [
            'product' => $this->productId ? Product::active()->find($this->productId) : null,
        ]);
    }
}
