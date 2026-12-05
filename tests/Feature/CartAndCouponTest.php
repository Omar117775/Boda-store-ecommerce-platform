<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Cart\Page;
use App\Livewire\Product\Detail;
use App\Models\Cart;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class CartAndCouponTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_add_update_and_remove(): void
    {
        $product = $this->product(['stock_quantity' => 3]);
        $carts = app(CartService::class);

        $item = $carts->add($product, null, 1);
        $carts->updateQuantity($item, 50);
        $this->assertSame(3, $item->refresh()->quantity);

        $carts->updateQuantity($item, 0);
        $this->assertSame(0, $carts->current()->items->count());
    }

    public function test_variant_products_require_a_variant(): void
    {
        $product = $this->product();
        $this->variant($product);

        $this->expectException(\RuntimeException::class);
        app(CartService::class)->add($product->refresh(), null);
    }

    public function test_variant_from_another_product_is_rejected(): void
    {
        $product = $this->product();
        $this->variant($product);
        $foreign = $this->variant($this->product());

        $this->expectException(\RuntimeException::class);
        app(CartService::class)->add($product->refresh(), $foreign);
    }

    public function test_product_page_component_adds_to_cart(): void
    {
        $product = $this->product();

        Livewire::test(Detail::class, ['product' => $product])
            ->call('incrementQuantity')
            ->call('addToCart')
            ->assertDispatched('cart-updated');

        $this->assertSame(2, Cart::firstOrFail()->items()->first()->quantity);
    }

    public function test_guest_cart_is_merged_on_login(): void
    {
        $product = $this->product();
        $user = $this->user('customer', ['password' => 'secret-password']);
        app(CartService::class)->add($product, null, 2);

        $this->withSession([CartService::SESSION_KEY => session(CartService::SESSION_KEY)])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect(route('account.index'));

        $this->assertSame(2, (int) Cart::where('user_id', $user->id)->firstOrFail()->items()->sum('quantity'));
    }

    public function test_discount_maths_and_caps(): void
    {
        $percentage = $this->coupon(['code' => 'P', 'value' => 10, 'max_discount_amount' => 150]);
        $fixed = $this->coupon(['code' => 'F', 'type' => 'fixed', 'value' => 250]);

        $this->assertEquals(100, $percentage->discountFor(1000));
        $this->assertEquals(150, $percentage->discountFor(5000));
        $this->assertEquals(250, $fixed->discountFor(1000));
        $this->assertEquals(80, $fixed->discountFor(80), 'a discount never exceeds the subtotal');
    }

    public function test_invalid_coupons_are_rejected(): void
    {
        $this->coupon(['code' => 'EXPIRED', 'expires_at' => now()->subDay()]);
        $this->coupon(['code' => 'FUTURE', 'starts_at' => now()->addDay()]);
        $this->coupon(['code' => 'OFF', 'is_active' => false]);
        $this->coupon(['code' => 'USEDUP', 'usage_limit' => 1, 'used_count' => 1]);
        $this->coupon(['code' => 'BIG', 'min_order_amount' => 5000]);
        $service = app(CouponService::class);

        foreach (['EXPIRED', 'FUTURE', 'OFF', 'USEDUP', 'BIG', 'NOPE', ''] as $code) {
            $this->assertNull($service->validate($code, 1000)['coupon'], $code);
        }

        $this->coupon(['code' => 'GOOD']);
        $this->assertNotNull($service->validate('good', 1000)['coupon']);
    }

    public function test_coupon_is_applied_counted_limited_per_customer_and_released_on_cancel(): void
    {
        [$governorate, $standard] = $this->shipping();
        $coupon = $this->coupon(['usage_limit_per_customer' => 1]);
        $product = $this->product(['price' => 1000]);
        $carts = app(CartService::class);

        $carts->add($product, null);
        $carts->current()->update(['coupon_id' => $coupon->id]);
        $order = app(CheckoutService::class)->place($carts->current(), $this->orderData($governorate->id, $standard->id));

        $this->assertEquals(100, $order->discount_total);
        $this->assertEquals(950, $order->grand_total);
        $this->assertSame(1, $coupon->refresh()->used_count);
        $this->assertNull(app(CouponService::class)->validate('SAVE10', 1000, null, '01012345678')['coupon']);

        app(CheckoutService::class)->transition($order, OrderStatus::Cancelled);

        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->assertNotNull(app(CouponService::class)->validate('SAVE10', 1000, null, '01012345678')['coupon']);
    }

    public function test_coupon_that_expires_after_being_applied_is_not_honoured(): void
    {
        [, $standard] = $this->shipping();
        $coupon = $this->coupon();
        $carts = app(CartService::class);
        $carts->add($this->product(), null);
        $carts->current()->update(['coupon_id' => $coupon->id]);
        $coupon->update(['expires_at' => now()->subMinute()]);

        $totals = app(PricingService::class)->totalsFor($carts->current(), $standard);

        $this->assertEquals(0, $totals['discount_total']);
        $this->assertNotNull($totals['coupon_error']);
    }

    public function test_coupon_guessing_is_rate_limited(): void
    {
        app(CartService::class)->add($this->product(), null);
        $component = Livewire::test(Page::class);

        for ($i = 0; $i < 8; $i++) {
            $component->set('couponCode', 'GUESS'.$i)->call('applyCoupon')->assertHasNoErrors();
        }

        $component->set('couponCode', 'GUESS9')->call('applyCoupon')->assertHasErrors('couponCode');
    }

    public function test_variant_labels_follow_option_order(): void
    {
        $product = $this->product();
        $size = $product->options()->create(['name_en' => 'Size', 'name_ar' => 'المقاس', 'sort_order' => 0]);
        $finish = $product->options()->create(['name_en' => 'Finish', 'name_ar' => 'التشطيب', 'sort_order' => 1]);
        $large = $size->values()->create(['value_en' => 'Large', 'value_ar' => 'كبير', 'sort_order' => 2]);
        $brass = $finish->values()->create(['value_en' => 'Brass', 'value_ar' => 'نحاس', 'sort_order' => 0]);
        $variant = $this->variant($product);
        $variant->optionValues()->sync([$brass->id, $large->id]);

        $this->assertSame('Large / Brass', $variant->refresh()->label('en'));
    }

    public function test_arabic_discounts_keep_the_minus_in_front(): void
    {
        app()->setLocale('ar');
        $this->assertStringStartsWith("\u{200E}−500", \App\Support\Money::discount(500));

        app()->setLocale('en');
        $this->assertStringStartsWith('−', \App\Support\Money::discount(500));
    }
}

