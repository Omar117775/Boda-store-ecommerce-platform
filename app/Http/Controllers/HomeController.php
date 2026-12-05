<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Queried directly rather than cached: every list below is eager-loaded
        // and bounded to a handful of rows, and an admin edit must show up on
        // the homepage immediately.
        $cardRelations = ['primaryImage', 'category', 'images' => fn ($q) => $q->limit(2)];

        return view('home', [
            'heroBanners' => Banner::live()->where('placement', 'hero')->get(),
            'promoBanner' => Banner::live()->where('placement', 'promo')->first(),

            'categories' => Category::active()
                ->roots()
                ->withTreeProductCount()
                ->orderBy('sort_order')
                ->get(),

            'featured' => Product::active()->with($cardRelations)
                ->where('is_featured', true)
                ->latest('published_at')
                ->limit(8)
                ->get(),

            'bestSellers' => Product::active()->with($cardRelations)
                ->where('is_best_seller', true)
                ->orderByDesc('sales_count')
                ->limit(4)
                ->get(),

            'newArrivals' => Product::active()->with($cardRelations)
                ->where('is_new_arrival', true)
                ->latest('published_at')
                ->limit(4)
                ->get(),

            'ramadan' => Product::active()->with($cardRelations)
                ->whereHas('category', function ($query) {
                    $query->where('slug', 'ramadan-decorations')
                        ->orWhereHas('parent', fn ($parent) => $parent->where('slug', 'ramadan-decorations'));
                })
                ->limit(4)
                ->get(),

            'testimonials' => Testimonial::active()->orderBy('sort_order')->limit(4)->get(),

            'showRamadan' => (bool) Setting::get('homepage.ramadan_section_enabled', true),
            'showTestimonials' => (bool) Setting::get('homepage.testimonials_enabled', true),
        ]);
    }
}
