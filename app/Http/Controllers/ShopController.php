<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    /**
     * The grid itself is a Livewire component so filtering and sorting happen
     * without a full page load; this controller only supplies the initial state
     * from the query string, which keeps the URL shareable and crawlable.
     */
    public function index(Request $request): View
    {
        return view('shop.index', [
            'initial' => [
                'search' => (string) $request->query('q', ''),
                'categorySlug' => (string) $request->query('category', ''),
                'sort' => (string) $request->query('sort', 'featured'),
                'onSale' => $request->boolean('sale'),
                'inStock' => $request->boolean('available'),
                'minPrice' => $request->query('min'),
                'maxPrice' => $request->query('max'),
            ],
            'rootCategories' => Category::active()->roots()->orderBy('sort_order')->get(),
        ]);
    }
}
