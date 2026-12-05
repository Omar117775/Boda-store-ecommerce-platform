<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), function () {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('shop.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
                ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['loc' => route('faq'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ];

            foreach (Category::active()->get() as $category) {
                $urls[] = [
                    'loc' => route('categories.show', $category->slug),
                    'lastmod' => $category->updated_at?->toAtomString(),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            }

            foreach (Product::active()->cursor() as $product) {
                $urls[] = [
                    'loc' => route('products.show', $product->slug),
                    'lastmod' => $product->updated_at?->toAtomString(),
                    'priority' => '0.7',
                    'changefreq' => 'weekly',
                ];
            }

            foreach (Page::active()->get() as $page) {
                $urls[] = [
                    'loc' => route('pages.show', $page->slug),
                    'lastmod' => $page->updated_at?->toAtomString(),
                    'priority' => '0.4',
                    'changefreq' => 'monthly',
                ];
            }

            $body = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
                .'xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

            foreach ($urls as $url) {
                $body .= "  <url>\n";
                $body .= '    <loc>'.e($url['loc'])."</loc>\n";

                if (! empty($url['lastmod'])) {
                    $body .= '    <lastmod>'.$url['lastmod']."</lastmod>\n";
                }

                $body .= '    <changefreq>'.$url['changefreq']."</changefreq>\n";
                $body .= '    <priority>'.$url['priority']."</priority>\n";

                // Both language variants of the same page.
                foreach (['ar', 'en'] as $locale) {
                    $alternate = $url['loc'].'?lang='.$locale;
                    $body .= '    <xhtml:link rel="alternate" hreflang="'.$locale.'" href="'.e($alternate)."\"/>\n";
                }

                $body .= "  </url>\n";
            }

            return $body.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /track',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /register',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        // Keep staging and local out of the index entirely.
        if (! app()->isProduction()) {
            $lines = ['User-agent: *', 'Disallow: /'];
        }

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
