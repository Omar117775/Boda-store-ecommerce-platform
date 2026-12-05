<?php

namespace Tests\Feature;

use App\Livewire\Product\Detail;
use App\Livewire\Product\QuickView;
use App\Livewire\Shop\ProductGrid;
use App\Models\Category;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    private function anOrder(?int $userId = null): Order
    {
        Mail::fake();
        [$governorate, $standard] = $this->shipping();
        app(CartService::class)->add($this->product(), null);
        $order = app(CheckoutService::class)->place(
            app(CartService::class)->current(),
            $this->orderData($governorate->id, $standard->id),
        );
        $order->update(['user_id' => $userId]);
        session()->forget('boda_last_order');

        return $order;
    }

    public function test_public_pages_render_in_both_languages(): void
    {
        $category = $this->category(['slug' => 'lanterns']);
        $product = $this->product(['category_id' => $category->id, 'name_en' => 'Aswan Fanous', 'name_ar' => 'فانوس أسوان']);

        $paths = ['/', '/shop', '/categories/lanterns', '/products/'.$product->slug, '/cart',
            '/contact', '/faq', '/track', '/login', '/register', '/forgot-password'];

        foreach ($paths as $path) {
            $this->get($path.'?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
            $this->get($path.'?lang=en')->assertOk()->assertSee('dir="ltr"', false);
        }

        $this->get('/products/'.$product->slug.'?lang=ar')->assertSee('فانوس أسوان');
        $this->get('/products/'.$product->slug.'?lang=en')->assertSee('Aswan Fanous');
    }

    public function test_inactive_products_are_hidden(): void
    {
        $product = $this->product(['is_active' => false]);

        $this->get('/products/'.$product->slug)->assertNotFound();
        Livewire::test(ProductGrid::class)->assertDontSee($product->name);
    }

    public function test_search_filters_and_sorting_use_the_database(): void
    {
        app()->setLocale('en');
        $category = $this->category(['slug' => 'copper']);
        $this->product(['name_en' => 'Cheap Tray', 'price' => 100, 'category_id' => $category->id]);
        $this->product(['name_en' => 'Dear Tray', 'price' => 900, 'category_id' => $category->id]);
        $this->product(['name_en' => 'Linen Drape', 'price' => 500, 'stock_quantity' => 0]);

        Livewire::test(ProductGrid::class)
            ->set('search', 'Tray')->assertSee('Cheap Tray')->assertDontSee('Linen Drape')
            ->set('search', '')->set('maxPrice', '200')->assertSee('Cheap Tray')->assertDontSee('Dear Tray')
            ->call('clearFilters')->set('inStock', true)->assertDontSee('Linen Drape')
            ->call('clearFilters')->set('categorySlug', 'copper')->assertDontSee('Linen Drape')
            ->set('sort', 'price_desc')->assertSeeInOrder(['Dear Tray', 'Cheap Tray'])
            ->set('categorySlug', 'no-such-category')->assertDontSee('Cheap Tray');
    }

    public function test_language_switch_never_redirects_off_site(): void
    {
        foreach (['https://evil.test/x', 'http://localhost.evil.test/', '//evil.test'] as $target) {
            $this->get('/locale/en?redirect='.urlencode($target))->assertRedirect(route('home'));
        }

        $this->get('/locale/en?redirect='.urlencode('http://localhost//evil.test'))
            ->assertRedirect(url('/evil.test'));
        $this->get('/locale/en?redirect='.urlencode('http://localhost/shop?sort=newest'))
            ->assertRedirect(url('/shop?sort=newest'));
    }

    public function test_order_confirmation_is_private(): void
    {
        $owner = $this->user('customer');
        $order = $this->anOrder($owner->id);
        $url = route('checkout.confirmation', $order->order_number);

        $this->get($url)->assertNotFound();
        $this->actingAs($this->user('customer'))->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($this->user('customer'))
            ->get(route('account.orders.show', $order->order_number))->assertNotFound();
    }

    public function test_tracking_requires_matching_phone_and_signed_url(): void
    {
        $order = $this->anOrder();

        $this->get('/track/'.$order->order_number)->assertForbidden();

        $this->post('/track', ['order_number' => $order->order_number, 'phone' => '01199999999'])
            ->assertSessionHasErrors('order_number');

        $response = $this->post('/track', ['order_number' => $order->order_number, 'phone' => '01012345678']);
        $this->get($response->headers->get('Location'))->assertOk()->assertSee($order->order_number);
    }

    public function test_sitemap_lists_products_and_non_production_robots_blocks_all(): void
    {
        $product = $this->product();

        $this->get('/sitemap.xml')->assertOk()->assertSee('/products/'.$product->slug);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_quick_view_opens_a_product_and_can_add_it_to_the_cart(): void
    {
        $product = $this->product();

        Livewire::test(QuickView::class)
            ->assertDontSee($product->name)
            ->dispatch('open-quick-view', slug: $product->slug)
            ->assertSee($product->name)
            ->call('close')
            ->assertDontSee($product->name)
            ->dispatch('open-quick-view', slug: 'no-such-product')
            ->assertSet('productId', null);

        Livewire::test(Detail::class, ['product' => $product, 'compact' => true])->call('addToCart');
        $this->assertSame(1, app(CartService::class)->current()->items->count());
    }

    public function test_missing_pages_use_the_branded_error_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('BODA STORE');
    }

    public function test_long_listings_are_paginated(): void
    {
        $category = $this->category();

        foreach (range(1, 13) as $i) {
            $this->product(['category_id' => $category->id]);
        }

        Livewire::test(ProductGrid::class)
            ->assertViewHas('products', fn ($page) => $page->count() === 12 && $page->total() === 13)
            ->call('nextPage')
            ->assertViewHas('products', fn ($page) => $page->count() === 1);
    }

    public function test_a_new_visitor_gets_arabic_even_with_an_english_phone(): void
    {
        $this->get('/', ['Accept-Language' => 'en-US,en;q=0.9'])->assertOk()->assertSee('dir="rtl"', false);
        $this->get('/?lang=en')->assertSee('dir="ltr"', false);
        $this->get('/')->assertSee('dir="ltr"', false);
    }

    public function test_a_category_page_lists_its_tree_without_a_category_filter(): void
    {
        app()->setLocale('en');
        $parent = $this->category(['slug' => 'curtains']);
        $child = $this->category(['slug' => 'sheer', 'parent_id' => $parent->id]);
        $this->product(['category_id' => $child->id, 'name_en' => 'Sheer Panel']);
        $this->product(['name_en' => 'Brass Tray']);

        Livewire::test(ProductGrid::class, ['lockedCategory' => 'curtains', 'initial' => ['categorySlug' => 'curtains']])
            ->assertSet('categorySlug', '')
            ->assertSee('Sheer Panel')
            ->assertDontSee('Brass Tray')
            ->call('clearFilters')
            ->assertDontSee('Brass Tray');
    }

    public function test_category_counts_include_subcategories(): void
    {
        $parent = $this->category(['slug' => 'curtains']);
        $child = $this->category(['slug' => 'sheer', 'parent_id' => $parent->id]);
        $this->product(['category_id' => $child->id]);
        $this->product(['category_id' => $parent->id]);
        $this->product(['category_id' => $child->id, 'is_active' => false]);

        $this->assertSame(2, (int) Category::roots()->withTreeProductCount()->firstWhere('slug', 'curtains')->products_count);
    }

    public function test_product_cards_offer_quick_view_to_touch_devices(): void
    {
        $product = $this->product(['name_en' => 'Touch Lantern']);

        $this->get('/shop?lang=en')
            ->assertOk()
            ->assertSee('aria-label="Quick view: Touch Lantern"', false)
            ->assertSee('pointer-fine:lg:hidden', false);
    }
}

