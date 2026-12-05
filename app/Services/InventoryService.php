<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Single point of truth for stock levels.
 *
 * Deductions use conditional UPDATE ... WHERE stock_quantity >= n so two
 * concurrent checkouts can never oversell: the second UPDATE affects 0 rows
 * and the transaction is rolled back.
 */
class InventoryService
{
    /** Sellable quantity, PHP_INT_MAX when inventory is not tracked. */
    public function availableFor(Product $product, ?ProductVariant $variant = null): int
    {
        if (! $product->track_inventory || $product->allow_backorder) {
            return PHP_INT_MAX;
        }

        return (int) ($variant?->stock_quantity ?? $product->stock_quantity);
    }

    /**
     * Atomically deduct stock for one order line.
     *
     * @throws \RuntimeException when stock is insufficient
     */
    public function deduct(Product $product, ?ProductVariant $variant, int $quantity, ?Model $reference = null): void
    {
        if (! $product->track_inventory || $product->allow_backorder) {
            return;
        }

        if ($variant !== null) {
            $affected = DB::table('product_variants')
                ->where('id', $variant->id)
                ->where('stock_quantity', '>=', $quantity)
                ->decrement('stock_quantity', $quantity);
        } else {
            $affected = DB::table('products')
                ->where('id', $product->id)
                ->where('stock_quantity', '>=', $quantity)
                ->decrement('stock_quantity', $quantity);
        }

        if ($affected === 0) {
            throw new \RuntimeException(__('cart.errors.insufficient_stock', ['name' => $product->name]));
        }

        if ($variant !== null) {
            $this->syncProductStockFromVariants($product);
        }

        $this->record($product, $variant, -$quantity, InventoryMovementType::Sale, $reference);
    }

    /** Return stock to the pool (order cancelled / returned). */
    public function restore(Product $product, ?ProductVariant $variant, int $quantity, InventoryMovementType $type, ?Model $reference = null): void
    {
        if (! $product->track_inventory) {
            return;
        }

        if ($variant !== null) {
            DB::table('product_variants')->where('id', $variant->id)->increment('stock_quantity', $quantity);
        } else {
            DB::table('products')->where('id', $product->id)->increment('stock_quantity', $quantity);
        }

        if ($variant !== null) {
            $this->syncProductStockFromVariants($product);
        }

        $this->record($product, $variant, $quantity, $type, $reference);
    }

    /** Set an absolute stock level from the admin panel, recording the delta. */
    public function adjustTo(Product $product, ?ProductVariant $variant, int $newQuantity, ?string $note = null): void
    {
        if ($newQuantity < 0) {
            throw new \InvalidArgumentException('Stock cannot be negative.');
        }

        DB::transaction(function () use ($product, $variant, $newQuantity, $note) {
            $table = $variant !== null ? 'product_variants' : 'products';
            $id = $variant?->id ?? $product->id;

            // Locked so a sale landing mid-adjustment is not silently lost.
            $current = (int) DB::table($table)->where('id', $id)->lockForUpdate()->value('stock_quantity');
            $delta = $newQuantity - $current;

            if ($delta === 0) {
                return;
            }

            DB::table($table)->where('id', $id)->update(['stock_quantity' => $newQuantity]);

            if ($variant !== null) {
                $this->syncProductStockFromVariants($product);
            }

            $this->record(
                $product,
                $variant,
                $delta,
                $delta > 0 ? InventoryMovementType::Restock : InventoryMovementType::Adjustment,
                null,
                $note,
            );
        });
    }

    /** Release every line of an order back into stock. */
    public function releaseOrder(Order $order, InventoryMovementType $type): void
    {
        $order->loadMissing('items.product', 'items.variant');

        foreach ($order->items as $item) {
            if (! $item->product) {
                continue;
            }

            $this->restore($item->product, $item->variant, $item->quantity, $type, $order);
        }
    }

    private function record(
        Product $product,
        ?ProductVariant $variant,
        int $change,
        InventoryMovementType $type,
        ?Model $reference = null,
        ?string $note = null,
    ): void {
        $after = $variant !== null
            ? (int) DB::table('product_variants')->where('id', $variant->id)->value('stock_quantity')
            : (int) DB::table('products')->where('id', $product->id)->value('stock_quantity');

        InventoryMovement::create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity_change' => $change,
            'quantity_after' => $after,
            'type' => $type,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'user_id' => Auth::id(),
            'note' => $note,
        ]);
    }

    /** Products at or below their low-stock threshold, in total or in any active variant. */
    public function lowStockQuery(): Builder
    {
        return Product::query()
            ->where('track_inventory', true)
            ->where('allow_backorder', false)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereColumn('products.stock_quantity', '<=', 'products.low_stock_threshold')
                ->orWhereHas('variants', fn (Builder $variant) => $variant
                    ->where('is_active', true)
                    ->whereColumn('product_variants.stock_quantity', '<=', 'products.low_stock_threshold')));
    }

    /** Recompute a parent product's stock from its variants. */
    public function syncProductStockFromVariants(Product $product): void
    {
        if (! $product->has_variants) {
            return;
        }

        // A direct query so the caller's in-memory model is not left dirty.
        DB::table('products')->where('id', $product->id)->update([
            'stock_quantity' => (int) $product->variants()->where('is_active', true)->sum('stock_quantity'),
        ]);
    }

    /** @param  iterable<OrderItem>  $items */
    public function assertAvailable(iterable $items): void
    {
        foreach ($items as $item) {
            $available = $this->availableFor($item->product, $item->variant);

            if ($available < $item->quantity) {
                throw new \RuntimeException(__('cart.errors.insufficient_stock', ['name' => $item->product->name]));
            }
        }
    }
}
