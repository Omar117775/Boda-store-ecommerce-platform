<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Checkout\Form;
use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function checkout(array $data): Order
    {
        return app(CheckoutService::class)->place(app(CartService::class)->current(), $data);
    }

    public function test_order_totals_are_calculated_on_the_server_and_snapshotted(): void
    {
        [$governorate, $standard] = $this->shipping();
        $product = $this->product(['price' => 1000, 'sale_price' => 800]);

        app(CartService::class)->add($product, null, 2);
        $order = $this->checkout($this->orderData($governorate->id, $standard->id));

        $this->assertEquals(1600, $order->subtotal);
        $this->assertEquals(50, $order->shipping_total);
        $this->assertEquals(1650, $order->grand_total);
        $this->assertEquals(8, $product->refresh()->stock_quantity);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertTrue(app(CartService::class)->current()->items->isEmpty());
        Mail::assertSent(OrderPlaced::class);

        // A later catalogue change must not rewrite history.
        $product->update(['name_en' => 'Renamed', 'price' => 9999, 'sale_price' => null]);
        $item = $order->items()->first();
        $this->assertNotSame('Renamed', $item->product_name_en);
        $this->assertEquals(800, $item->unit_price);
        $this->assertEquals(1600, $item->line_total);
    }

    public function test_free_shipping_applies_to_standard_but_never_to_express(): void
    {
        [$governorate, $standard, $express] = $this->shipping();
        $product = $this->product(['price' => 4000]);

        app(CartService::class)->add($product, null);
        $this->assertEquals(0, $this->checkout($this->orderData($governorate->id, $standard->id))->shipping_total);

        app(CartService::class)->add($product->refresh(), null);
        $this->assertEquals(150, $this->checkout($this->orderData($governorate->id, $express->id))->shipping_total);
    }

    public function test_stock_cannot_be_oversold(): void
    {
        [$governorate, $standard] = $this->shipping();
        $product = $this->product(['stock_quantity' => 2]);

        app(CartService::class)->add($product, null, 2);

        // Someone else buys one between "add to cart" and "place order".
        $product->update(['stock_quantity' => 1]);

        try {
            $this->checkout($this->orderData($governorate->id, $standard->id));
            $this->fail('Checkout should have been rejected');
        } catch (ValidationException) {
            $this->assertSame(0, Order::count());
            $this->assertSame(1, $product->refresh()->stock_quantity);
        }

        $this->expectException(\RuntimeException::class);
        app(InventoryService::class)->deduct($product, null, 2);
    }

    public function test_replaying_a_submit_returns_the_same_order(): void
    {
        [$governorate, $standard] = $this->shipping();
        app(CartService::class)->add($this->product(), null);
        $data = $this->orderData($governorate->id, $standard->id, ['idempotency_key' => 'abc-123']);

        $first = $this->checkout($data);
        $second = $this->checkout($data);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Order::count());
    }

    public function test_online_payment_is_refused(): void
    {
        [$governorate, $standard] = $this->shipping();
        app(CartService::class)->add($this->product(), null);

        $this->expectException(ValidationException::class);
        $this->checkout($this->orderData($governorate->id, $standard->id, ['payment_method' => 'card']));
    }

    public function test_variant_stock_and_parent_total_stay_in_step(): void
    {
        [$governorate, $standard] = $this->shipping();
        $product = $this->product();
        $small = $this->variant($product, ['stock_quantity' => 3]);
        $this->variant($product, ['stock_quantity' => 4, 'price' => 1500]);
        $product->refresh();
        $this->assertSame(7, $product->stock_quantity);

        app(CartService::class)->add($product, $small, 3);
        $order = $this->checkout($this->orderData($governorate->id, $standard->id));

        $this->assertSame(0, $small->refresh()->stock_quantity);
        $this->assertSame(4, $product->refresh()->stock_quantity);

        app(CheckoutService::class)->transition($order, OrderStatus::Cancelled);

        $this->assertSame(3, $small->refresh()->stock_quantity);
        $this->assertSame(7, $product->refresh()->stock_quantity);
    }

    public function test_a_cancelled_order_cannot_be_reopened_and_releases_stock_once(): void
    {
        [$governorate, $standard] = $this->shipping();
        $product = $this->product(['stock_quantity' => 5]);
        app(CartService::class)->add($product, null, 2);
        $order = $this->checkout($this->orderData($governorate->id, $standard->id));

        $service = app(CheckoutService::class);
        $order = $service->transition($order, OrderStatus::Cancelled);
        $service->transition($order, OrderStatus::Cancelled);

        try {
            $service->transition($order, OrderStatus::Pending);
            $this->fail('A cancelled order must stay cancelled');
        } catch (ValidationException) {
            $this->assertSame(5, $product->refresh()->stock_quantity);
        }

        $this->assertSame(2, $order->statusHistory()->count());
    }

    public function test_delivery_settles_cash_on_delivery(): void
    {
        [$governorate, $standard] = $this->shipping();
        app(CartService::class)->add($this->product(), null);
        $order = $this->checkout($this->orderData($governorate->id, $standard->id));
        $service = app(CheckoutService::class);

        foreach ([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $order = $service->transition($order, $status);
        }

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(PaymentStatus::Paid, $order->payments()->first()->status);
    }

    public function test_guest_can_check_out_through_the_form(): void
    {
        [$governorate] = $this->shipping();
        app(CartService::class)->add($this->product(), null);

        Livewire::test(Form::class)
            ->set('customerName', 'Mona Hassan')
            ->set('customerPhone', '+20 101 234 5678')
            ->set('governorateId', $governorate->id)
            ->set('city', 'Maadi')
            ->set('streetAddress', '12 Road 9')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('01012345678', $order->customer_phone);
        $this->assertEquals(1050, $order->grand_total);

        $this->get(route('checkout.confirmation', $order->order_number))->assertOk()->assertSee($order->order_number);
    }

    public function test_form_validates_phone_and_required_fields(): void
    {
        $this->shipping();
        app(CartService::class)->add($this->product(), null);

        Livewire::test(Form::class)
            ->set('customerPhone', '12345')
            ->call('placeOrder')
            ->assertHasErrors(['customerName', 'customerPhone', 'governorateId', 'city', 'streetAddress']);

        $this->assertSame(0, Order::count());
    }

    public function test_failed_submit_signals_the_page_and_errors_clear_once_fixed(): void
    {
        [$governorate] = $this->shipping();
        app(CartService::class)->add($this->product(), null);

        Livewire::test(Form::class)
            ->call('placeOrder')
            ->assertDispatched('checkout-invalid')
            ->assertHasErrors(['customerPhone', 'governorateId'])
            ->set('customerPhone', '123')
            ->assertHasErrors('customerPhone')
            ->set('customerPhone', '01012345678')
            ->assertHasNoErrors('customerPhone')
            ->set('governorateId', $governorate->id)
            ->assertHasNoErrors('governorateId');
    }
}

