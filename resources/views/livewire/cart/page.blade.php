@use('App\Support\Money')

<div class="shell pb-24">
    @if (! $cart || $cart->items->isEmpty())
        <div class="flex flex-col items-center justify-center border-y border-charcoal/10 py-28 text-center">
            <span aria-hidden="true" class="font-display text-6xl text-charcoal/12">—</span>
            <h2 class="mt-6 font-display text-2xl">{{ __('cart.empty_title') }}</h2>
            <p class="mt-3 max-w-sm text-sm text-charcoal/65">{{ __('cart.empty_text') }}</p>
            <a href="{{ route('shop.index') }}" class="tap-target btn btn-primary mt-8">{{ __('common.actions.shop_now') }}</a>
        </div>
    @else
        <div class="grid gap-12 lg:grid-cols-[1fr_22rem] lg:gap-16">

            {{-- Items --}}
            <div class="min-w-0">
                <div class="flex items-center justify-between border-b border-charcoal/12 pb-4">
                    <p class="tnum text-[0.8125rem] text-charcoal/65">
                        {{ $cart->items_count === 1
                            ? __('cart.summary.items_one')
                            : __('cart.summary.items', ['count' => $cart->items_count]) }}
                    </p>
                    <button type="button" wire:click="clearCart"
                            wire:confirm="{{ __('cart.notices.cleared') }}"
                            class="tap-target text-[0.75rem] text-charcoal/65 underline-offset-2 transition-colors hover:text-copper hover:underline">
                        {{ __('common.actions.clear_all') }}
                    </button>
                </div>

                <ul class="divide-y divide-charcoal/10">
                    @foreach ($cart->items as $item)
                        <li wire:key="cart-item-{{ $item->id }}" class="flex gap-5 py-7">
                            <a href="{{ route('products.show', $item->product->slug) }}"
                               class="block w-24 shrink-0 overflow-hidden bg-ivory-200 sm:w-32">
                                @php $img = $item->variant?->image ?? $item->product->primaryImage; @endphp
                                @if ($img)
                                    <img src="{{ Storage::disk('public')->url($img->path) }}"
                                         alt="{{ $item->product->name }}" width="128" height="160" loading="lazy"
                                         class="aspect-[4/5] w-full object-cover">
                                @endif
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        @if ($item->product->category)
                                            <p class="text-[0.6875rem] uppercase tracking-[0.14em] text-charcoal/65 rtl:text-xs rtl:normal-case rtl:tracking-normal">
                                                {{ $item->product->category->name }}
                                            </p>
                                        @endif

                                        <h3 class="mt-1 font-display text-lg">
                                            <a href="{{ route('products.show', $item->product->slug) }}"
                                               class="transition-colors hover:text-copper">{{ $item->product->name }}</a>
                                        </h3>

                                        @if ($item->variant)
                                            <p class="mt-1 text-[0.8125rem] text-charcoal/65">{{ $item->variant->label() }}</p>
                                        @endif

                                        <p class="tnum mt-2 text-[0.8125rem] text-charcoal/65">
                                            {{ Money::format($item->unit_price) }}
                                            @if ($item->original_unit_price > $item->unit_price)
                                                <span class="ms-1.5 text-charcoal/65 line-through">{{ Money::format($item->original_unit_price) }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <p class="tnum shrink-0 text-base font-medium">{{ Money::format($item->line_total) }}</p>
                                </div>

                                <div class="mt-auto flex items-center justify-between gap-4 pt-5">
                                    <div class="inline-flex items-center border border-charcoal/18">
                                        <button type="button" wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                                class="grid h-11 w-11 place-items-center lg:h-9 lg:w-9 transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                                                @disabled($item->quantity <= 1) aria-label="−">−</button>

                                        <span class="tnum w-9 text-center text-sm"
                                              wire:loading.class="opacity-40" wire:target="updateQuantity({{ $item->id }})">
                                            {{ $item->quantity }}
                                        </span>

                                        <button type="button" wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})"
                                                class="grid h-11 w-11 place-items-center lg:h-9 lg:w-9 transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                                                @disabled($item->quantity >= $item->available_stock) aria-label="+">+</button>
                                    </div>

                                    <button type="button" wire:click="removeItem({{ $item->id }})"
                                            class="tap-target text-[0.75rem] text-charcoal/65 underline-offset-2 transition-colors hover:text-copper hover:underline">
                                        {{ __('common.actions.remove') }}
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <a href="{{ route('shop.index') }}" class="tap-target link-underline mt-8 inline-block text-sm text-copper">
                    {{ __('common.actions.continue_shopping') }}
                </a>
            </div>

            {{-- Summary --}}
            <aside class="lg:sticky lg:top-[calc(var(--header-height)+1.5rem)] lg:self-start">
                <div class="border border-charcoal/12 bg-ivory-50 p-6">
                    <h2 class="font-display text-xl">{{ __('cart.summary.title') }}</h2>

                    <div class="mt-5">
                        @if ($cart->coupon)
                            <div class="flex items-center justify-between gap-3 border border-copper/30 bg-copper/5 px-3 py-2.5">
                                <p class="truncate text-[0.75rem] text-copper">{{ __('cart.coupon.applied', ['code' => $cart->coupon->code]) }}</p>
                                <button type="button" wire:click="removeCoupon" class="tap-target shrink-0 text-[0.6875rem] text-charcoal/65 hover:underline">
                                    {{ __('common.actions.remove') }}
                                </button>
                            </div>
                        @else
                            <form wire:submit="applyCoupon">
                                <label for="cart-coupon" class="field-label">{{ __('cart.coupon.label') }}</label>
                                <div class="flex gap-2">
                                    <input id="cart-coupon" type="text" wire:model="couponCode"
                                           placeholder="{{ __('cart.coupon.placeholder') }}"
                                           class="field field-boxed flex-1 py-2 text-sm uppercase" autocomplete="off">
                                    <button type="submit" class="btn btn-outline px-4 py-2 text-[0.6875rem]">
                                        {{ __('common.actions.apply') }}
                                    </button>
                                </div>
                            </form>
                            @error('couponCode') <p id="cart-page-couponCode-error" role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        @if ($couponError)
                                <p role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $couponError }}</p>
                            @endif
                        @endif
                    </div>

                    <dl class="mt-6 space-y-2.5 border-t border-charcoal/10 pt-5 text-sm">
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
                            <dd class="text-[0.75rem] text-charcoal/65">{{ __('cart.summary.shipping_at_checkout') }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between border-t border-charcoal/10 pt-3">
                            <dt class="font-medium">{{ __('cart.summary.total') }}</dt>
                            <dd class="tnum font-display text-2xl">
                                {{ Money::format($totals['subtotal'] - $totals['discount_total']) }}
                            </dd>
                        </div>
                    </dl>

                    @if ($totals['free_shipping_remaining'] !== null)
                        <p class="mt-4 text-[0.75rem] text-charcoal/65">
                            {{ __('cart.summary.free_shipping_progress', ['amount' => Money::format($totals['free_shipping_remaining'])]) }}
                        </p>
                    @else
                        <p class="mt-4 text-[0.75rem] text-forest">{{ __('cart.summary.free_shipping_reached') }}</p>
                    @endif

                    <a href="{{ route('checkout.index') }}" class="btn btn-primary mt-6 w-full">
                        {{ __('common.actions.checkout') }}
                    </a>

                    <p class="mt-4 text-center text-[0.6875rem] text-charcoal/65">{{ __('common.footer.payment_note') }}</p>
                </div>
            </aside>
        </div>
    @endif
</div>
