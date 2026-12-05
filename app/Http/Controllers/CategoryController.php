<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category): View
    {
        if (! $category->is_active) {
            throw new NotFoundHttpException;
        }

        $category->load(['parent', 'children' => fn ($q) => $q->active()->orderBy('sort_order')]);

        return view('categories.show', [
            'category' => $category,
            'initial' => [
                'search' => (string) $request->query('q', ''),
                'categorySlug' => $category->slug,
                'sort' => (string) $request->query('sort', 'featured'),
                'onSale' => $request->boolean('sale'),
                'inStock' => $request->boolean('available'),
                'minPrice' => $request->query('min'),
                'maxPrice' => $request->query('max'),
            ],
        ]);
    }
}
