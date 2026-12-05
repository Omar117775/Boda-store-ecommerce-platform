<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductController extends Controller
{
    public function show(Request $request, Product $product): View
    {
        if (! $product->is_active || ($product->published_at && $product->published_at->isFuture())) {
            throw new NotFoundHttpException;
        }

        $product->load([
            'category.parent',
            'images',
            'options.values',
            'variants.optionValues',
            'variants.image',
            'specifications',
            'approvedReviews' => fn ($q) => $q->limit(12),
        ]);

        // Count a view once per session so a refresh does not inflate popularity.
        $viewedKey = 'viewed_product_'.$product->id;

        if (! $request->session()->has($viewedKey)) {
            $product->incrementViews();
            $request->session()->put($viewedKey, true);
        }

        // The cards also read a second photo for the hover swap.
        $cards = ['primaryImage', 'category', 'images' => fn ($q) => $q->limit(2)];

        $related = Product::active()
            ->with($cards)
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('sales_count')
            ->limit(4)
            ->get();

        if ($related->count() < 4) {
            $related = $related->concat(
                Product::active()
                    ->with($cards)
                    ->whereKeyNot($product->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->where('is_featured', true)
                    ->limit(4 - $related->count())
                    ->get()
            );
        }

        return view('products.show', [
            'product' => $product,
            'related' => $related,
            'schema' => $this->schema($product),
        ]);
    }

    /** schema.org Product structured data, so rich results show price and stock. */
    private function schema(Product $product): array
    {
        $image = $product->primaryImage
            ? Storage::disk('public')->url($product->primaryImage->path)
            : null;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => strip_tags((string) ($product->short_description ?: $product->description)),
            'sku' => $product->sku,
            'category' => $product->category?->name,
            'brand' => ['@type' => 'Brand', 'name' => 'BODA STORE'],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $product->slug),
                'priceCurrency' => 'EGP',
                'price' => number_format($product->effective_price, 2, '.', ''),
                'availability' => $product->is_in_stock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];

        if ($image) {
            $schema['image'] = [$image];
        }

        if ($product->reviews_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $product->rating_avg,
                'reviewCount' => (string) $product->reviews_count,
            ];
        }

        return $schema;
    }
}
