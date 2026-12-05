<?php

namespace App\Livewire\Checkout;

use App\Livewire\Concerns\InteractsWithCart;
use App\Models\Address;
use App\Models\City;
use App\Models\Order;
use App\Models\Governorate;
use App\Models\ShippingMethod;
use App\Rules\EgyptianPhone;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\PricingService;
use App\Services\ShippingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Livewire\Concerns\ThrottlesActions;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use ThrottlesActions;
    use InteractsWithCart;

    // --- Contact -----------------------------------------------------------
    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    // --- Address -----------------------------------------------------------
    public ?int $savedAddressId = null;

    public ?int $governorateId = null;

    public string $city = '';

    public string $streetAddress = '';

    public string $building = '';

    public string $apartment = '';

    public string $landmark = '';

    public string $deliveryNotes = '';

    public bool $saveAddress = false;

    // --- Fulfilment --------------------------------------------------------
    public ?int $shippingMethodId = null;

    public string $paymentMethod = 'cod';

    // --- Coupon ------------------------------------------------------------
    public string $couponCode = '';

    public ?string $couponError = null;

    public bool $placing = false;

    /**
     * Guards against a double submit creating two orders: generated once when
     * the component mounts and sent with the order, which carries a unique
     * index on the column.
     */
    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        $this->idempotencyKey = (string) Str::uuid();

        if ($user = Auth::user()) {
            $this->customerName = $user->name;
            $this->customerEmail = (string) $user->email;
            $this->customerPhone = (string) $user->phone;

            if ($address = $user->defaultAddress()) {
                $this->applyAddress($address);
            }
        }

        $this->shippingMethodId = app(ShippingService::class)->defaultMethod()?->id;
    }

    protected function rules(): array
    {
        return [
            'customerName' => ['required', 'string', 'min:3', 'max:120'],
            'customerPhone' => ['required', 'string', new EgyptianPhone],
            'customerEmail' => ['nullable', 'email', 'max:255'],
            'governorateId' => ['required', 'integer', 'exists:governorates,id'],
            'city' => ['required', 'string', 'max:120'],
            'streetAddress' => ['required', 'string', 'min:5', 'max:255'],
            'building' => ['nullable', 'string', 'max:60'],
            'apartment' => ['nullable', 'string', 'max:60'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'deliveryNotes' => ['nullable', 'string', 'max:1000'],
            'shippingMethodId' => ['required', 'integer', 'exists:shipping_methods,id'],
            'paymentMethod' => ['required', 'in:cod'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'customerName' => __('checkout.contact.name'),
            'customerPhone' => __('checkout.contact.phone'),
            'customerEmail' => __('checkout.contact.email'),
            'governorateId' => __('checkout.address.governorate'),
            'city' => __('checkout.address.city'),
            'streetAddress' => __('checkout.address.street'),
            'shippingMethodId' => __('checkout.shipping.title'),
        ];
    }

    /** A field that was flagged is re-checked as soon as it changes. */
    public function updated(string $property): void
    {
        if ($this->getErrorBag()->has($property)) {
            $this->validateOnly($property);
        }
    }

    public function updatedSavedAddressId(mixed $value): void
    {
        if (! $value) {
            return;
        }

        $address = Auth::user()?->addresses()->find($value);

        if ($address) {
            $this->applyAddress($address);
        }
    }

    private function applyAddress(Address $address): void
    {
        $this->savedAddressId = $address->id;
        $this->governorateId = $address->governorate_id;
        $this->city = $address->city;
        $this->streetAddress = $address->street_address;
        $this->building = (string) $address->building;
        $this->apartment = (string) $address->apartment;
        $this->landmark = (string) $address->landmark;
        $this->customerPhone = $address->phone;
    }

    public function updatedGovernorateId(): void
    {
        $this->city = '';
        $this->savedAddressId = null;
    }

    public function applyCoupon(): void
    {
        $this->couponError = null;
        // Stops coupon codes being guessed by brute force.
        $this->throttle('coupon', 8, 60, 'couponCode');
        $cart = $this->cart();

        if (! $cart) {
            return;
        }

        $result = app(CouponService::class)->validate(
            $this->couponCode,
            $cart->subtotal,
            Auth::user(),
            EgyptianPhone::normalise($this->customerPhone) ?? $this->customerPhone,
        );

        if ($result['coupon'] === null) {
            $this->couponError = $result['error'];

            return;
        }

        $cart->update(['coupon_id' => $result['coupon']->id]);
        $this->couponCode = '';
        $this->cartChanged();
    }

    public function removeCoupon(): void
    {
        $this->cart()?->update(['coupon_id' => null]);
        $this->couponError = null;
        $this->cartChanged();
    }

    public function placeOrder()
    {
        $this->placing = true;

        try {
            $validated = $this->validate();
            $this->throttle('checkout', 10, 600, 'cart');

            // A replayed submit finds its cart already emptied: send the
            // customer to the order it created instead of an error.
            if ($previous = Order::where('idempotency_key', $this->idempotencyKey)->first()) {
                session(['boda_last_order' => $previous->order_number]);

                return $this->redirect(route('checkout.confirmation', $previous->order_number), navigate: false);
            }

            $cart = $this->cart();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('checkout.errors.empty_cart')]);
            }

            $phone = EgyptianPhone::normalise($this->customerPhone);

            $order = app(CheckoutService::class)->place($cart, [
                'customer_name' => $validated['customerName'],
                'customer_email' => $this->customerEmail ?: null,
                'customer_phone' => $phone,
                'governorate_id' => (int) $validated['governorateId'],
                'city' => $validated['city'],
                'street_address' => $validated['streetAddress'],
                'building' => $this->building ?: null,
                'apartment' => $this->apartment ?: null,
                'landmark' => $this->landmark ?: null,
                'delivery_notes' => $this->deliveryNotes ?: null,
                'shipping_method_id' => (int) $validated['shippingMethodId'],
                'payment_method' => $this->paymentMethod,
                'idempotency_key' => $this->idempotencyKey,
            ], Auth::user());

            if ($this->saveAddress && Auth::check()) {
                $this->persistAddress($phone);
            }

            session(['boda_last_order' => $order->order_number]);
            $this->cartChanged();

            return $this->redirect(route('checkout.confirmation', $order->order_number), navigate: false);
        } catch (ValidationException $e) {
            $this->placing = false;
            // The button is far below the fields: bring the first error into view.
            $this->dispatch('checkout-invalid');

            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $this->placing = false;

            $this->addError('cart', __('checkout.errors.failed'));

            return null;
        }
    }

    private function persistAddress(string $phone): void
    {
        $user = Auth::user();

        $address = $user->addresses()->firstOrNew([
            'governorate_id' => $this->governorateId,
            'city' => $this->city,
            'street_address' => $this->streetAddress,
        ]);

        $address->fill([
            'full_name' => $this->customerName,
            'phone' => $phone,
            'building' => $this->building ?: null,
            'apartment' => $this->apartment ?: null,
            'landmark' => $this->landmark ?: null,
            'is_default' => $user->addresses()->count() === 0,
        ])->save();
    }

    public function render()
    {
        $cart = $this->cart();
        $shipping = app(ShippingService::class);

        $method = $this->shippingMethodId
            ? ShippingMethod::active()->with('rates')->find($this->shippingMethodId)
            : $shipping->defaultMethod();

        $totals = $cart
            ? app(PricingService::class)->totalsFor(
                $cart,
                $method,
                $this->governorateId,
                Auth::user(),
                EgyptianPhone::normalise($this->customerPhone) ?? null,
            )
            : null;

        return view('livewire.checkout.form', [
            'cart' => $cart,
            'totals' => $totals,
            'governorates' => $shipping->governorates(),
            'cities' => $this->governorateId
                ? City::active()->where('governorate_id', $this->governorateId)->orderBy('sort_order')->get()
                : collect(),
            'shippingMethods' => $shipping->methods(),
            'savedAddresses' => Auth::check() ? Auth::user()->addresses()->with('governorate')->get() : collect(),
            'shippingService' => $shipping,
        ]);
    }
}
