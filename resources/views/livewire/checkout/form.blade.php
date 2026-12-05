@use('App\Support\Money')

<form wire:submit="placeOrder" novalidate
      x-data
      x-on:checkout-invalid.window="setTimeout(() => {
          const error = $el.querySelector('.field-error, [role=alert]');
          (error?.closest('div') ?? $el).scrollIntoView({ block: 'center', behavior: 'smooth' });
          error?.matches('input, textarea') && error.focus({ preventScroll: true });
      }, 150)"
      class="shell grid gap-12 pb-24 lg:grid-cols-[1fr_24rem] lg:gap-16">

    {{-- ----------------------------------------------------------- Left: form --}}
    <div class="min-w-0 space-y-12">

        @error('cart')
            <div role="alert" class="border border-[#A8453A]/40 bg-[#A8453A]/8 px-4 py-3 text-sm text-[#8E3B31]">
                {{ $message }}
            </div>
        @enderror

        @error('coupon')
            <div role="alert" class="border border-[#A8453A]/40 bg-[#A8453A]/8 px-4 py-3 text-sm text-[#8E3B31]">
                {{ $message }}
            </div>
        @enderror

        {{-- Contact --}}
        <section>
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 border-b border-charcoal/12 pb-4">
                <h2 class="font-display text-2xl">
                    <span class="tnum me-3 text-sm text-copper">01</span>{{ __('checkout.contact.title') }}
                </h2>

                @guest
                    <p class="text-[0.8125rem] text-charcoal/65">
                        {{ __('checkout.contact.have_account') }}
                        <a href="{{ route('login') }}" class="tap-target link-underline text-copper">{{ __('checkout.contact.sign_in') }}</a>
                    </p>
                @endguest
            </div>

            <div class="mt-7 grid gap-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="co-name" class="field-label">{{ __('checkout.contact.name') }}</label>
                    <input id="co-name" type="text" wire:model.live.blur="customerName"
                           autocomplete="name"
                           class="field @error('customerName') field-error @enderror" @error('customerName') aria-invalid="true" aria-describedby="checkout-form-customerName-error" @enderror>
                    @error('customerName') <p id="checkout-form-customerName-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="co-phone" class="field-label">{{ __('checkout.contact.phone') }}</label>
                    <input id="co-phone" type="tel" wire:model.live.blur="customerPhone"
                           inputmode="tel" autocomplete="tel" dir="ltr" placeholder="01012345678"
                           class="field tnum @error('customerPhone') field-error @enderror" @error('customerPhone') aria-invalid="true" aria-describedby="checkout-form-customerPhone-error" @enderror>
                    @error('customerPhone')
                        <p id="checkout-form-customerPhone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p>
                    @else
                        <p class="mt-1.5 text-[0.75rem] text-charcoal/65">{{ __('checkout.contact.phone_hint') }}</p>
                    @enderror
                </div>

                <div>
                    <label for="co-email" class="field-label">
                        {{ __('checkout.contact.email') }}
                        <span class="normal-case tracking-normal text-charcoal/65">({{ __('common.labels.optional') }})</span>
                    </label>
                    <input id="co-email" type="email" wire:model.live.blur="customerEmail"
                           autocomplete="email" dir="ltr"
                           class="field @error('customerEmail') field-error @enderror" @error('customerEmail') aria-invalid="true" aria-describedby="checkout-form-customerEmail-error" @enderror>
                    @error('customerEmail')
                        <p id="checkout-form-customerEmail-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p>
                    @else
                        <p class="mt-1.5 text-[0.75rem] text-charcoal/65">{{ __('checkout.contact.email_hint') }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Address --}}
        <section>
            <h2 class="border-b border-charcoal/12 pb-4 font-display text-2xl">
                <span class="tnum me-3 text-sm text-copper">02</span>{{ __('checkout.address.title') }}
            </h2>

            @if ($savedAddresses->isNotEmpty())
                <div class="mt-7">
                    <label for="co-saved" class="field-label">{{ __('checkout.address.saved') }}</label>
                    <select id="co-saved" wire:model.live="savedAddressId" class="field">
                        <option value="">{{ __('checkout.address.use_new') }}</option>
                        @foreach ($savedAddresses as $address)
                            <option value="{{ $address->id }}">
                                {{ $address->label ? $address->label.' — ' : '' }}{{ $address->street_address }}, {{ $address->city }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="mt-7 grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="co-gov" class="field-label">{{ __('checkout.address.governorate') }}</label>
                    <select id="co-gov" wire:model.live="governorateId"
                            class="field @error('governorateId') field-error @enderror" @error('governorateId') aria-invalid="true" aria-describedby="checkout-form-governorateId-error" @enderror>
                        <option value="">{{ __('checkout.address.governorate_placeholder') }}</option>
                        @foreach ($governorates as $governorate)
                            <option value="{{ $governorate->id }}">{{ $governorate->name }}</option>
                        @endforeach
                    </select>
                    @error('governorateId') <p id="checkout-form-governorateId-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="co-city" class="field-label">{{ __('checkout.address.city') }}</label>
                    @if ($cities->isNotEmpty())
                        <select id="co-city" wire:model.live.blur="city" class="field @error('city') field-error @enderror" @error('city') aria-invalid="true" aria-describedby="checkout-form-city-error" @enderror>
                            <option value="">{{ __('checkout.address.city_placeholder') }}</option>
                            @foreach ($cities as $cityOption)
                                <option value="{{ $cityOption->name }}">{{ $cityOption->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="co-city" type="text" wire:model.live.blur="city"
                               class="field @error('city') field-error @enderror" @error('city') aria-invalid="true" aria-describedby="checkout-form-city-error" @enderror
                               autocomplete="address-level2">
                    @endif
                    @error('city') <p id="checkout-form-city-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="co-street" class="field-label">{{ __('checkout.address.street') }}</label>
                    <input id="co-street" type="text" wire:model.live.blur="streetAddress"
                           placeholder="{{ __('checkout.address.street_placeholder') }}"
                           autocomplete="address-line1"
                           class="field @error('streetAddress') field-error @enderror" @error('streetAddress') aria-invalid="true" aria-describedby="checkout-form-streetAddress-error" @enderror>
                    @error('streetAddress') <p id="checkout-form-streetAddress-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-6 sm:col-span-2 sm:grid-cols-3">
                    <div>
                        <label for="co-building" class="field-label">{{ __('checkout.address.building') }}</label>
                        <input id="co-building" type="text" wire:model.blur="building" class="field tnum">
                    </div>
                    <div>
                        <label for="co-apt" class="field-label">{{ __('checkout.address.apartment') }}</label>
                        <input id="co-apt" type="text" wire:model.blur="apartment" class="field tnum">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="co-landmark" class="field-label">{{ __('checkout.address.landmark') }}</label>
                        <input id="co-landmark" type="text" wire:model.blur="landmark" class="field">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="co-notes" class="field-label">
                        {{ __('checkout.address.notes') }}
                        <span class="normal-case tracking-normal text-charcoal/65">({{ __('common.labels.optional') }})</span>
                    </label>
                    <textarea id="co-notes" wire:model.blur="deliveryNotes" rows="2"
                              placeholder="{{ __('checkout.address.notes_placeholder') }}"
                              class="field resize-none"></textarea>
                </div>

                @auth
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm sm:col-span-2">
                        <input type="checkbox" wire:model="saveAddress"
                               class="h-4 w-4 rounded-none border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
                        <span>{{ __('checkout.address.save_address') }}</span>
                    </label>
                @endauth
            </div>
        </section>

        {{-- Delivery method --}}
        <section>
            <h2 class="border-b border-charcoal/12 pb-4 font-display text-2xl">
                <span class="tnum me-3 text-sm text-copper">03</span>{{ __('checkout.shipping.title') }}
            </h2>

            @if (! $governorateId)
                <p class="mt-6 text-sm text-charcoal/65">{{ __('checkout.shipping.select_governorate_first') }}</p>
            @else
                <div class="mt-6 space-y-3">
                    @foreach ($shippingMethods as $method)
                        @php
                            [$min, $max] = $shippingService->estimatedDays($method, $governorateId);
                            $cost = $shippingService->costFor($method, $governorateId, ($totals['subtotal'] ?? 0) - ($totals['discount_total'] ?? 0));
                        @endphp

                        <label wire:key="ship-{{ $method->id }}"
                               @class([
                                   'flex cursor-pointer items-start gap-4 border p-4 transition-colors',
                                   'border-copper bg-copper/5' => $shippingMethodId === $method->id,
                                   'border-charcoal/15 hover:border-charcoal/35' => $shippingMethodId !== $method->id,
                               ])>
                            <input type="radio" wire:model.live="shippingMethodId" value="{{ $method->id }}"
                                   class="mt-1 h-4 w-4 shrink-0 border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">

                            <span class="flex-1">
                                <span class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="text-sm font-medium">{{ $method->name }}</span>
                                    <span class="tnum text-sm {{ $cost == 0 ? 'text-forest' : '' }}">
                                        {{ $cost == 0 ? __('common.labels.free') : Money::format($cost) }}
                                    </span>
                                </span>
                                <span class="mt-1 block text-[0.75rem] text-charcoal/65">
                                    {{ $min === $max ? __('checkout.shipping.estimate_one', ['min' => $min]) : __('checkout.shipping.estimate', ['min' => $min, 'max' => $max]) }}
                                    @if ($method->description) · {{ $method->description }} @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('shippingMethodId') <p id="checkout-form-shippingMethodId-error" role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            @endif
        </section>

        {{-- Payment --}}
        <section>
            <h2 class="border-b border-charcoal/12 pb-4 font-display text-2xl">
                <span class="tnum me-3 text-sm text-copper">04</span>{{ __('checkout.payment.title') }}
            </h2>

            <div class="mt-6 space-y-3">
                <label class="flex cursor-pointer items-start gap-4 border border-copper bg-copper/5 p-4">
                    <input type="radio" wire:model="paymentMethod" value="cod" checked
                           class="mt-1 h-4 w-4 shrink-0 border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
                    <span>
                        <span class="block text-sm font-medium">{{ __('checkout.payment.cod') }}</span>
                        <span class="mt-1 block text-[0.75rem] text-charcoal/65">{{ __('checkout.payment.cod_hint') }}</span>
                    </span>
                </label>

                {{-- Shown, but genuinely disabled: no gateway is wired up, so no
                     online payment can be simulated. --}}
                <div class="flex items-start gap-4 border border-dashed border-charcoal/15 p-4 opacity-55">
                    <span class="mt-1 h-4 w-4 shrink-0 rounded-full border border-charcoal/25"></span>
                    <span>
                        <span class="block text-sm font-medium">{{ __('checkout.payment.online_soon') }}</span>
                        <span class="mt-1 block text-[0.75rem] text-charcoal/65">{{ __('checkout.payment.online_disabled') }}</span>
                    </span>
                </div>
            </div>
        </section>
    </div>

    {{-- -------------------------------------------------------- Right: summary --}}
    <aside class="lg:sticky lg:top-[calc(var(--header-height)+1.5rem)] lg:self-start">
        <div class="border border-charcoal/12 bg-ivory-50 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="font-display text-xl">{{ __('checkout.summary.title') }}</h2>
                <a href="{{ route('cart.index') }}" class="tap-target link-underline text-[0.75rem] text-charcoal/65">
                    {{ __('checkout.summary.edit_cart') }}
                </a>
            </div>

            @if ($cart)
                <ul class="mt-5 max-h-72 space-y-4 overflow-y-auto pe-1">
                    @foreach ($cart->items as $item)
                        <li wire:key="sum-{{ $item->id }}" class="flex gap-3">
                            @php $img = $item->variant?->image ?? $item->product->primaryImage; @endphp
                            <div class="relative w-14 shrink-0 bg-ivory-200">
                                @if ($img)
                                    <img src="{{ Storage::disk('public')->url($img->path) }}" alt=""
                                         width="56" height="70" loading="lazy" class="aspect-[4/5] w-full object-cover">
                                @endif
                                <span class="tnum absolute -end-1.5 -top-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-forest px-1 text-[0.625rem] text-ivory">
                                    {{ $item->quantity }}
                                </span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[0.8125rem] font-medium">{{ $item->product->name }}</p>
                                @if ($item->variant)
                                    <p class="truncate text-[0.6875rem] text-charcoal/65">{{ $item->variant->label() }}</p>
                                @endif
                            </div>

                            <p class="tnum shrink-0 text-[0.8125rem]">{{ Money::format($item->line_total) }}</p>
                        </li>
                    @endforeach
                </ul>

                {{-- Coupon --}}
                <div class="mt-5 border-t border-charcoal/10 pt-5">
                    @if ($cart->coupon)
                        <div class="flex items-center justify-between gap-3 border border-copper/30 bg-copper/5 px-3 py-2">
                            <p class="truncate text-[0.75rem] text-copper">{{ __('cart.coupon.applied', ['code' => $cart->coupon->code]) }}</p>
                            <button type="button" wire:click="removeCoupon" class="tap-target shrink-0 text-[0.6875rem] text-charcoal/65 hover:underline">
                                {{ __('common.actions.remove') }}
                            </button>
                        </div>
                    @else
                        <div class="flex gap-2">
                            <input type="text" wire:model="couponCode"
                                   wire:keydown.enter.prevent="applyCoupon"
                                   placeholder="{{ __('cart.coupon.placeholder') }}"
                                   class="field field-boxed flex-1 py-2 text-sm uppercase">
                            <button type="button" wire:click="applyCoupon" class="btn btn-outline px-4 py-2 text-[0.6875rem]">
                                {{ __('common.actions.apply') }}
                            </button>
                        </div>
                        @error('couponCode') <p id="checkout-form-couponCode-error" role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        @if ($couponError)
                            <p role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $couponError }}</p>
                        @endif
                    @endif
                </div>

                {{-- Totals --}}
                <dl class="mt-5 space-y-2.5 border-t border-charcoal/10 pt-5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-charcoal/65">{{ __('cart.summary.subtotal') }}</dt>
                        <dd class="tnum">{{ Money::format($totals['subtotal']) }}</dd>
                    </div>

                    @if ($totals['discount_total'] > 0)
                        <div class="flex justify-between text-copper">
                            <dt>{{ __('cart.summary.discount') }}</dt>
                            <dd class="tnum">{{ Money::discount($totals['discount_total']) }}</dd>
                        </div>
                    @endif

                    <div class="flex justify-between">
                        <dt class="text-charcoal/65">{{ __('cart.summary.shipping') }}</dt>
                        <dd class="tnum">
                            @if (! $governorateId)
                                <span class="text-[0.75rem] text-charcoal/65">{{ __('cart.summary.shipping_at_checkout') }}</span>
                            @elseif ($totals['shipping_total'] == 0)
                                <span class="text-forest">{{ __('common.labels.free') }}</span>
                            @else
                                {{ Money::format($totals['shipping_total']) }}
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-baseline justify-between border-t border-charcoal/10 pt-3">
                        <dt class="font-medium">{{ __('cart.summary.total') }}</dt>
                        <dd class="tnum font-display text-2xl">{{ Money::format($totals['grand_total']) }}</dd>
                    </div>
                </dl>

                <button type="submit"
                        class="btn btn-primary mt-6 w-full"
                        wire:loading.attr="disabled"
                        wire:target="placeOrder"
                        @disabled($placing)>
                    <span wire:loading.remove wire:target="placeOrder">{{ __('checkout.summary.place_order') }}</span>
                    <span wire:loading wire:target="placeOrder" class="flex items-center gap-2">
                        <span class="h-3 w-3 animate-spin rounded-full border border-ivory/60 border-t-transparent"></span>
                        {{ __('checkout.summary.placing') }}
                    </span>
                </button>

                <p class="mt-4 text-center text-[0.6875rem] leading-relaxed text-charcoal/65">
                    {!! __('checkout.summary.terms_note', [
                        'terms' => '<a href="'.route('pages.show', 'terms').'" class="link-underline">'.__('checkout.summary.terms').'</a>',
                        'privacy' => '<a href="'.route('pages.show', 'privacy-policy').'" class="link-underline">'.__('checkout.summary.privacy').'</a>',
                    ]) !!}
                </p>
            @endif
        </div>
    </aside>
</form>
