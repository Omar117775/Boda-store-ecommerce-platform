@use('App\Support\Money')

@php
    [$minDays, $maxDays] = app(\App\Services\ShippingService::class)
        ->estimatedDays($order->shippingMethod, $order->governorate_id);

    // The studio works Saturday to Thursday; Friday is the only day off.
    $workingDay = function (int $days) use ($order) {
        $date = ($order->placed_at ?? now())->copy();

        while ($days > 0) {
            $date->addDay();
            $days -= $date->isFriday() ? 0 : 1;
        }

        return $date->isoFormat('D MMM');
    };
@endphp

<x-layouts.app :title="__('checkout.confirmation.title')">
    <div class="shell max-w-3xl py-16 md:py-24">

        <div class="text-center" data-reveal="up">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full border border-forest/25 bg-forest/5">
                <svg class="h-7 w-7 text-forest" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>

            <h1 class="mt-7 font-display text-[clamp(2rem,4.5vw,3.25rem)] leading-[1.06]">
                {{ __('checkout.confirmation.title') }}
            </h1>

            <p class="mt-4 text-[1.0625rem] text-charcoal/75">
                {{ __('checkout.confirmation.thanks', ['name' => $order->customer_name]) }}
            </p>
            <p class="mt-2 text-[0.9375rem] text-charcoal/65">{{ __('checkout.confirmation.text') }}</p>
        </div>

        @if ($order->customer_email)
            <p class="mt-4 text-center text-[0.8125rem] text-charcoal/65">
                {{ __('checkout.confirmation.email_sent', ['email' => $order->customer_email]) }}
            </p>
        @endif

        {{-- Key facts --}}
        <dl class="mt-12 grid gap-px overflow-hidden border border-charcoal/12 bg-charcoal/12 sm:grid-cols-3" data-reveal="up" data-reveal-delay="0.08">
            <div class="bg-ivory p-5">
                <dt class="eyebrow">{{ __('checkout.confirmation.order_number') }}</dt>
                <dd class="tnum mt-2 font-display text-lg">{{ $order->order_number }}</dd>
            </div>
            <div class="bg-ivory p-5">
                <dt class="eyebrow">{{ __('checkout.confirmation.estimated_delivery') }}</dt>
                <dd class="tnum mt-2 font-display text-lg">
                    {{ $workingDay($minDays) }} – {{ $workingDay($maxDays) }}
                </dd>
            </div>
            <div class="bg-ivory p-5">
                <dt class="eyebrow">{{ __('orders.labels.total') }}</dt>
                <dd class="tnum mt-2 font-display text-lg text-copper">{{ Money::format($order->grand_total) }}</dd>
            </div>
        </dl>

        @if ($order->payment_method === 'cod')
            <p class="mt-5 border border-copper/30 bg-copper/5 p-4 text-center text-sm text-copper" data-reveal="fade">
                {{ __('checkout.confirmation.payment_note', ['amount' => Money::format($order->grand_total)]) }}
            </p>
        @endif

        {{-- Items --}}
        <section class="mt-12" data-reveal="up">
            <h2 class="border-b border-charcoal/12 pb-4 font-display text-xl">{{ __('orders.labels.items') }}</h2>

            <ul class="divide-y divide-charcoal/10">
                @foreach ($order->items as $item)
                    <li class="flex gap-4 py-5">
                        <div class="w-16 shrink-0 bg-ivory-200">
                            @if ($item->image_path)
                                <img src="{{ Storage::disk('public')->url($item->image_path) }}" alt=""
                                     width="64" height="80" loading="lazy" class="aspect-[4/5] w-full object-cover">
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">{{ $item->product_name }}</p>
                            @if ($item->variant_label)
                                <p class="mt-0.5 text-[0.8125rem] text-charcoal/65">{{ $item->variant_label }}</p>
                            @endif
                            <p class="tnum mt-1 text-[0.8125rem] text-charcoal/65">
                                {{ __('orders.labels.quantity') }} {{ $item->quantity }} × {{ Money::format($item->unit_price) }}
                            </p>
                        </div>

                        <p class="tnum shrink-0 text-sm font-medium">{{ Money::format($item->line_total) }}</p>
                    </li>
                @endforeach
            </ul>

            <dl class="space-y-2.5 border-t border-charcoal/12 pt-5 text-sm">
                <div class="flex justify-between">
                    <dt class="text-charcoal/65">{{ __('orders.labels.subtotal') }}</dt>
                    <dd class="tnum">{{ Money::format($order->subtotal) }}</dd>
                </div>
                @if ($order->discount_total > 0)
                    <div class="flex justify-between text-copper">
                        <dt>{{ __('orders.labels.discount') }} @if ($order->coupon_code) ({{ $order->coupon_code }}) @endif</dt>
                        <dd class="tnum">{{ Money::discount($order->discount_total) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-charcoal/65">{{ __('orders.labels.shipping') }} — {{ $order->shipping_method_name }}</dt>
                    <dd class="tnum">{{ $order->shipping_total == 0 ? __('common.labels.free') : Money::format($order->shipping_total) }}</dd>
                </div>
                <div class="flex items-baseline justify-between border-t border-charcoal/12 pt-3">
                    <dt class="font-medium">{{ __('orders.labels.total') }}</dt>
                    <dd class="tnum font-display text-2xl">{{ Money::format($order->grand_total) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Delivery --}}
        <section class="mt-12 grid gap-8 sm:grid-cols-2" data-reveal="up">
            <div>
                <h2 class="eyebrow">{{ __('orders.labels.shipping_address') }}</h2>
                <address class="mt-3 space-y-1 text-sm not-italic leading-relaxed text-charcoal/75">
                    <p class="font-medium text-charcoal">{{ $order->customer_name }}</p>
                    @foreach ($order->shipping_address_lines as $line)
                        <p><bdi>{{ $line }}</bdi></p>
                    @endforeach
                    <p class="tnum" dir="ltr">{{ $order->customer_phone }}</p>
                </address>
            </div>

            <div>
                <h2 class="eyebrow">{{ __('orders.labels.payment_method') }}</h2>
                <p class="mt-3 text-sm text-charcoal/75">{{ __('orders.payment_method.'.$order->payment_method) }}</p>

                @if ($order->delivery_notes)
                    <h2 class="eyebrow mt-6">{{ __('orders.labels.notes') }}</h2>
                    <p class="mt-3 text-sm text-charcoal/75"><bdi>{{ $order->delivery_notes }}</bdi></p>
                @endif
            </div>
        </section>

        {{-- Next steps --}}
        <div class="mt-12 flex flex-wrap gap-3 border-t border-charcoal/12 pt-8" data-reveal="fade">
            <a href="{{ route('shop.index') }}" class="btn btn-primary">{{ __('common.actions.continue_shopping') }}</a>

            @auth
                <a href="{{ route('account.orders.show', $order->order_number) }}" class="btn btn-outline">
                    {{ __('orders.labels.track') }}
                </a>
            @else
                <a href="{{ route('orders.track') }}" class="btn btn-outline">{{ __('checkout.confirmation.track') }}</a>
            @endauth
        </div>

        @guest
            <p class="mt-6 text-sm text-charcoal/65">
                {{ __('checkout.confirmation.create_account') }}
                <a href="{{ route('register') }}" class="tap-target link-underline text-copper">{{ __('account.auth.register') }}</a>
            </p>
        @endguest
    </div>
</x-layouts.app>
