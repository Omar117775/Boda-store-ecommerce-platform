@use('App\Support\Money')

<div x-data="{ open: @entangle('open').live }"
     @open-cart.window="open = true"
     @keydown.escape.window="open = false"
     x-effect="window.boda?.setScrollLock(open)"
     class="relative z-[70]">

    {{-- Scrim --}}
    <div x-cloak x-show="open"
         x-transition:enter="transition-opacity ease-out duration-400"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-250"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="open = false"
         class="fixed inset-0 bg-charcoal/45 backdrop-blur-[2px]"></div>

    {{-- Panel --}}
    <aside x-cloak x-show="open"
           x-transition:enter="transition-transform ease-[var(--ease-editorial)] duration-500"
           x-transition:enter-start="translate-x-full rtl:-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition-transform ease-in duration-300"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full rtl:-translate-x-full"
           class="fixed inset-y-0 end-0 flex w-[min(28rem,100vw)] flex-col bg-ivory shadow-[0_0_60px_-10px_rgba(41,39,34,0.35)]"
           role="dialog" aria-modal="true" aria-label="{{ __('cart.drawer_title') }}" x-trap="open">

        <header class="flex items-center justify-between border-b border-charcoal/10 px-6 py-5">
            <h2 class="font-display text-xl">
                {{ __('cart.drawer_title') }}
                @if ($cart && $cart->items_count > 0)
                    <span class="tnum ms-1 text-sm text-charcoal/65">({{ $cart->items_count }})</span>
                @endif
            </h2>

            <button type="button" @click="open = false"
                    class="-me-2 grid h-10 w-10 place-items-center transition-colors hover:text-copper"
                    aria-label="{{ __('common.actions.close') }}">
                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="m2 2 12 12M14 2 2 14" stroke="currentColor" stroke-width="1.3"/>
                </svg>
            </button>
        </header>

        @if (! $cart || $cart->items->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center gap-5 px-8 text-center">
                <svg class="h-10 w-10 text-charcoal/20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M3.5 5.75h13l-1.1 10.1a1.5 1.5 0 0 1-1.5 1.4H6.1a1.5 1.5 0 0 1-1.5-1.4L3.5 5.75Z"
                          stroke="currentColor" stroke-width="1.1" stroke-linejoin="round"/>
                    <path d="M7.25 8V5.5a2.75 2.75 0 0 1 5.5 0V8" stroke="currentColor" stroke-width="1.1" stroke-linecap="round"/>
                </svg>
                <div>
                    <p class="font-display text-lg">{{ __('cart.empty_title') }}</p>
                    <p class="mt-2 text-sm text-charcoal/65">{{ __('cart.empty_text') }}</p>
                </div>
                <a href="{{ route('shop.index') }}" class="btn btn-primary mt-2" @click="open = false">
                    {{ __('common.actions.shop_now') }}
                </a>
            </div>
        @else
            {{-- Free shipping progress --}}
            @if ($totals && $totals['free_shipping_remaining'] !== null)
                @php
                    $threshold = $totals['free_shipping_remaining'] + $totals['subtotal'] - $totals['discount_total'];
                    $progress = $threshold > 0 ? min(100, round((($totals['subtotal'] - $totals['discount_total']) / $threshold) * 100)) : 0;
                @endphp
                <div class="border-b border-charcoal/10 bg-ivory-100 px-6 py-3.5">
                    <p class="text-[0.75rem] text-charcoal/70">
                        {{ __('cart.summary.free_shipping_progress', ['amount' => Money::format($totals['free_shipping_remaining'])]) }}
                    </p>
                    <div class="mt-2 h-[3px] w-full bg-charcoal/10">
                        <div class="h-full bg-copper transition-[width] duration-700 ease-[var(--ease-editorial)]"
                             style="width: {{ $progress }}%"></div>
                    </div>
                </div>
            @elseif ($totals && $totals['shipping_total'] == 0)
                <p class="border-b border-charcoal/10 bg-forest/5 px-6 py-3 text-[0.75rem] text-forest">
                    {{ __('cart.summary.free_shipping_reached') }}
                </p>
            @endif

            {{-- Line items --}}
            <ul class="flex-1 divide-y divide-charcoal/8 overflow-y-auto overscroll-contain px-6">
                @foreach ($cart->items as $item)
                    <li wire:key="drawer-item-{{ $item->id }}" class="flex gap-4 py-5">
                        <a href="{{ route('products.show', $item->product->slug) }}" @click="open = false"
                           class="block w-[4.5rem] shrink-0 overflow-hidden bg-ivory-200">
                            @php $img = $item->variant?->image ?? $item->product->primaryImage; @endphp
                            @if ($img)
                                <img src="{{ Storage::disk('public')->url($img->path) }}"
                                     alt="{{ $item->product->name }}"
                                     width="72" height="90" loading="lazy"
                                     class="aspect-[4/5] w-full object-cover">
                            @endif
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('products.show', $item->product->slug) }}" @click="open = false"
                                       class="block truncate text-sm font-medium transition-colors hover:text-copper">
                                        {{ $item->product->name }}
                                    </a>
                                    @if ($item->variant)
                                        <p class="mt-0.5 truncate text-[0.75rem] text-charcoal/65">{{ $item->variant->label() }}</p>
                                    @endif
                                </div>

                                <button type="button" wire:click="removeItem({{ $item->id }})"
                                        class="tap-target shrink-0 text-[0.6875rem] text-charcoal/65 underline-offset-2 transition-colors hover:text-copper hover:underline">
                                    {{ __('common.actions.remove') }}
                                </button>
                            </div>

                            <div class="mt-auto flex items-end justify-between gap-3 pt-3">
                                {{-- Quantity stepper --}}
                                <div class="inline-flex items-center border border-charcoal/15">
                                    <button type="button"
                                            wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                            class="grid h-10 w-10 place-items-center text-sm lg:h-8 lg:w-8 transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                                            @disabled($item->quantity <= 1)
                                            aria-label="−">−</button>

                                    <span class="tnum w-8 text-center text-sm" wire:loading.class="opacity-40"
                                          wire:target="updateQuantity({{ $item->id }})">{{ $item->quantity }}</span>

                                    <button type="button"
                                            wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})"
                                            class="grid h-10 w-10 place-items-center text-sm lg:h-8 lg:w-8 transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                                            @disabled($item->quantity >= $item->available_stock)
                                            aria-label="+">+</button>
                                </div>

                                <p class="tnum shrink-0 text-sm font-medium">{{ Money::format($item->line_total) }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Summary --}}
            <footer class="border-t border-charcoal/10 px-6 py-5">
                {{-- Coupon --}}
                @if ($cart->coupon)
                    <div class="mb-4 flex items-center justify-between gap-3 border border-copper/30 bg-copper/5 px-3.5 py-2.5">
                        <p class="truncate text-[0.75rem] text-copper">
                            {{ __('cart.coupon.applied', ['code' => $cart->coupon->code]) }}
                        </p>
                        <button type="button" wire:click="removeCoupon"
                                class="tap-target shrink-0 text-[0.6875rem] text-charcoal/65 underline-offset-2 hover:underline">
                            {{ __('common.actions.remove') }}
                        </button>
                    </div>
                @else
                    <form wire:submit="applyCoupon" class="mb-4 flex gap-2">
                        <input type="text" wire:model="couponCode"
                               placeholder="{{ __('cart.coupon.placeholder') }}"
                               class="field field-boxed flex-1 py-2 text-sm uppercase"
                               autocomplete="off">
                        <button type="submit" class="btn btn-outline px-4 py-2 text-[0.6875rem]">
                            {{ __('common.actions.apply') }}
                        </button>
                    </form>

                    @error('couponCode') <p id="cart-drawer-couponCode-error" role="alert" class="mt-2 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        @if ($couponError)
                        <p role="alert" class="-mt-2 mb-4 text-[0.75rem] text-[#A8453A]">{{ $couponError }}</p>
                    @endif
                @endif

                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-charcoal/65">{{ __('cart.summary.subtotal') }}</dt>
                        <dd class="tnum">{{ Money::format($totals['subtotal']) }}</dd>
                    </div>

                    @if ($totals['discount_total'] > 0)
                        <div class="flex items-center justify-between text-copper">
                            <dt>{{ __('cart.summary.discount') }}</dt>
                            <dd class="tnum">{{ Money::discount($totals['discount_total']) }}</dd>
                        </div>
                    @endif

                    <div class="flex items-center justify-between">
                        <dt class="text-charcoal/65">{{ __('cart.summary.shipping') }}</dt>
                        <dd class="text-[0.75rem] text-charcoal/65">{{ __('cart.summary.shipping_at_checkout') }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between border-t border-charcoal/10 pt-3 text-base">
                        <dt class="font-medium">{{ __('cart.summary.total') }}</dt>
                        <dd class="tnum font-display text-xl">{{ Money::format($totals['subtotal'] - $totals['discount_total']) }}</dd>
                    </div>
                </dl>

                <div class="mt-5 grid gap-2">
                    <a href="{{ route('checkout.index') }}" class="btn btn-primary w-full">
                        {{ __('common.actions.checkout') }}
                    </a>
                    <a href="{{ route('cart.index') }}" @click="open = false"
                       class="btn btn-outline w-full">{{ __('cart.title') }}</a>
                </div>
            </footer>
        @endif
    </aside>
</div>
