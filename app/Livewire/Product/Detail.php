<?php

namespace App\Livewire\Product;

use App\Livewire\Concerns\InteractsWithCart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\InventoryService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Detail extends Component
{
    use InteractsWithCart;

    public Product $product;

    /** Trimmed layout used inside the quick view dialog. */
    #[Locked]
    public bool $compact = false;

    /** option id => selected option value id */
    public array $selected = [];

    public int $quantity = 1;

    public int $activeImage = 0;

    public function mount(Product $product, bool $compact = false): void
    {
        $this->compact = $compact;
        $this->product = $product;
        $this->loadGraph();

        $this->preselectFirstAvailable();
    }

    public function hydrate(): void
    {
        $this->loadGraph();
    }

    private function loadGraph(): void
    {
        $this->product->loadMissing([
            'images', 'options.values', 'variants.optionValues', 'variants.image', 'specifications', 'category',
        ]);

        // Variant prices fall back to the parent: hand it over instead of re-querying it per variant.
        $this->product->variants->each->setRelation('product', $this->product);
    }

    /**
     * Pre-select the options of the first in-stock variant so the page opens on
     * something buyable instead of an empty state the customer has to solve.
     */
    private function preselectFirstAvailable(): void
    {
        if (! $this->product->has_variants) {
            return;
        }

        $variant = $this->product->variants
            ->where('is_active', true)
            ->sortByDesc(fn (ProductVariant $v) => $v->stock_quantity)
            ->first();

        if (! $variant) {
            return;
        }

        foreach ($variant->optionValues as $value) {
            $this->selected[$value->product_option_id] = $value->id;
        }
    }

    public function selectOption(int $optionId, int $valueId): void
    {
        $this->selected[$optionId] = $valueId;
        $this->quantity = 1;

        // Jump the gallery to the image attached to the resolved variant.
        $variant = $this->variant();

        if ($variant?->product_image_id) {
            $index = $this->product->images->search(fn ($img) => $img->id === $variant->product_image_id);

            if ($index !== false) {
                $this->activeImage = $index;
            }
        }
    }

    /** The variant matching every currently selected option, or null. */
    public function variant(): ?ProductVariant
    {
        if (! $this->product->has_variants) {
            return null;
        }

        $optionCount = $this->product->options->count();

        if (count($this->selected) < $optionCount) {
            return null;
        }

        $wanted = collect($this->selected)->values()->sort()->values()->all();

        return $this->product->variants->first(function (ProductVariant $variant) use ($wanted) {
            $have = $variant->optionValues->pluck('id')->sort()->values()->all();

            return $have === $wanted;
        });
    }

    /** Option value ids that lead to at least one active variant, given the other selections. */
    public function getSelectableValueIdsProperty(): array
    {
        if (! $this->product->has_variants) {
            return [];
        }

        $selectable = [];

        foreach ($this->product->options as $option) {
            foreach ($option->values as $value) {
                $candidate = $this->selected;
                $candidate[$option->id] = $value->id;

                $exists = $this->product->variants->contains(function (ProductVariant $variant) use ($candidate) {
                    if (! $variant->is_active) {
                        return false;
                    }

                    $ids = $variant->optionValues->pluck('id')->all();

                    foreach ($candidate as $valueId) {
                        if (! in_array($valueId, $ids, true)) {
                            return false;
                        }
                    }

                    return true;
                });

                if ($exists) {
                    $selectable[] = $value->id;
                }
            }
        }

        return $selectable;
    }

    public function getCurrentPriceProperty(): float
    {
        return $this->variant()?->effective_price ?? $this->product->effective_price;
    }

    public function getCurrentComparePriceProperty(): ?float
    {
        $variant = $this->variant();
        $base = $variant?->base_price ?? (float) $this->product->price;

        return $this->currentPrice < $base ? $base : null;
    }

    public function getAvailableStockProperty(): int
    {
        return app(InventoryService::class)->availableFor($this->product, $this->variant());
    }

    public function getCanAddProperty(): bool
    {
        if (! $this->product->is_active) {
            return false;
        }

        if ($this->product->has_variants && ! $this->variant()) {
            return false;
        }

        return $this->availableStock > 0;
    }

    public function incrementQuantity(): void
    {
        $this->quantity = min($this->quantity + 1, max(1, min($this->availableStock, 99)));
    }

    public function decrementQuantity(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min((int) $this->quantity, max(1, min($this->availableStock, 99))));
    }

    public function addToCart(): void
    {
        try {
            app(CartService::class)->add($this->product, $this->variant(), $this->quantity);
        } catch (\RuntimeException $e) {
            // CartService throws with a human message when it had to clamp
            // the quantity, which is a warning rather than a failure.
            $this->cartChanged();
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->cartChanged();
        $this->dispatch('added-to-cart');
        $this->toast(__('cart.notices.added'));
    }

    public function render()
    {
        return view('livewire.product.detail', [
            'variant' => $this->variant(),
            'selectableValueIds' => $this->selectableValueIds,
        ]);
    }
}
