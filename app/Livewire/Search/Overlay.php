<?php

namespace App\Livewire\Search;

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;

class Overlay extends Component
{
    public string $term = '';

    public bool $open = false;

    public function updatedTerm(): void
    {
        // Rendering handles the query; this hook exists so Livewire debounces.
    }

    public function render()
    {
        $term = trim($this->term);

        $products = mb_strlen($term) >= 2
            ? Product::active()
                ->with(['primaryImage', 'category'])
                ->search($term)
                ->orderByDesc('sales_count')
                ->limit(6)
                ->get()
            : collect();

        $categories = mb_strlen($term) >= 2
            ? Category::active()
                ->where(function ($q) use ($term) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                    $q->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like);
                })
                ->limit(4)
                ->get()
            : collect();

        return view('livewire.search.overlay', [
            'products' => $products,
            'categories' => $categories,
            'popular' => Product::active()->with('primaryImage')->orderByDesc('views_count')->limit(4)->get(),
        ]);
    }
}
