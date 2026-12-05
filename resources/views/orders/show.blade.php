@use('App\Support\Money')
@use('App\Enums\OrderStatus')

@props(['public' => true])

<x-layouts.app :title="__('orders.labels.order').' '.$order->order_number">
    <div class="shell max-w-4xl py-14 md:py-20">

        {{-- Header --}}
        <header class="flex flex-wrap items-start justify-between gap-6 border-b border-charcoal/12 pb-7">
            <div>
                <p class="eyebrow">{{ __('orders.labels.order') }}</p>
                <h1 class="tnum mt-3 font-display text-[clamp(1.75rem,3.6vw,2.75rem)] leading-tight">
                    {{ $order->order_number }}
                </h1>
                <p class="tnum mt-2 text-[0.8125rem] text-charcoal/65">
                    {{ __('orders.labels.placed_on') }} {{ $order->placed_at?->isoFormat('LL') }}
                </p>
            </div>

            <div class="sm:text-end">
                @php
                    $tone = match ($order->status) {
                        OrderStatus::Delivered => 'bg-forest text-ivory',
                        OrderStatus::Cancelled, OrderStatus::Returned => 'bg-charcoal text-ivory',
                        OrderStatus::Shipped => 'bg-copper text-ivory',
                        default => 'bg-ivory-200 text-charcoal',
                    };
                @endphp
                <span class="badge {{ $tone }}">{{ $order->status->label() }}</span>
                <p class="tnum mt-3 font-display text-2xl">{{ Money::format($order->grand_total) }}</p>
            </div>
        </header>

        {{-- Progress tracker --}}
        @unless ($order->status->releasesStock())
            <ol class="mt-10 grid gap-y-6 sm:grid-cols-5" aria-label="{{ __('orders.tracking.title') }}">
                @foreach ($order->tracking_steps as $index => $step)
                    <li class="relative flex items-start gap-3 sm:block">
                        {{-- Connector --}}
                        @if (! $loop->last)
                            <span aria-hidden="true"
                                  class="absolute start-[0.6875rem] top-6 h-full w-px sm:start-0 sm:top-[0.6875rem] sm:h-px sm:w-full
                                         {{ $step['done'] ? 'bg-copper' : 'bg-charcoal/15' }}"></span>
                        @endif

                        <span aria-hidden="true"
                              class="relative z-10 grid h-[1.375rem] w-[1.375rem] shrink-0 place-items-center rounded-full border
                                     {{ $step['done'] ? 'border-copper bg-copper' : 'border-charcoal/25 bg-ivory' }}">
                            @if ($step['done'])
                                <svg class="h-2.5 w-2.5 text-ivory" viewBox="0 0 12 12" fill="none">
                                    <path d="m2 6.2 2.6 2.6L10 3.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            @endif
                        </span>

                        <span class="sm:mt-3 sm:block">
                            <span class="block text-[0.8125rem] {{ $step['current'] ? 'font-medium text-copper' : ($step['done'] ? 'text-charcoal' : 'text-charcoal/65') }}">
                                {{ $step['label'] }}
                            </span>
                        </span>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="mt-8 border border-charcoal/20 bg-ivory-100 p-4 text-sm text-charcoal/70">
                {{ $order->status->label() }}
                @if ($order->cancelled_at) — {{ $order->cancelled_at->isoFormat('LL') }} @endif
            </p>
        @endunless

        {{-- Items --}}
        <section class="mt-12">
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
                            @if ($item->product_id)
                                <a href="{{ route('products.show', $item->product_slug) }}"
                                   class="text-sm font-medium transition-colors hover:text-copper">{{ $item->product_name }}</a>
                            @else
                                <p class="text-sm font-medium">{{ $item->product_name }}</p>
                            @endif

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
                    <dt class="text-charcoal/65">{{ __('orders.labels.shipping') }}</dt>
                    <dd class="tnum">{{ $order->shipping_total == 0 ? __('common.labels.free') : Money::format($order->shipping_total) }}</dd>
                </div>
                <div class="flex items-baseline justify-between border-t border-charcoal/12 pt-3">
                    <dt class="font-medium">{{ __('orders.labels.total') }}</dt>
                    <dd class="tnum font-display text-2xl">{{ Money::format($order->grand_total) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Delivery + payment --}}
        <section class="mt-12 grid gap-8 border-t border-charcoal/12 pt-8 sm:grid-cols-3">
            <div>
                <h2 class="eyebrow">{{ __('orders.labels.shipping_address') }}</h2>
                <address class="mt-3 space-y-1 text-sm not-italic leading-relaxed text-charcoal/75">
                    <p class="font-medium text-charcoal"><bdi>{{ $order->customer_name }}</bdi></p>
                    @foreach ($order->shipping_address_lines as $line)
                        <p><bdi>{{ $line }}</bdi></p>
                    @endforeach
                    <p class="tnum" dir="ltr">{{ $order->customer_phone }}</p>
                </address>
            </div>

            <div>
                <h2 class="eyebrow">{{ __('orders.labels.delivery_method') }}</h2>
                <p class="mt-3 text-sm text-charcoal/75">{{ $order->shipping_method_name }}</p>

                <h2 class="eyebrow mt-6">{{ __('orders.labels.payment_method') }}</h2>
                <p class="mt-3 text-sm text-charcoal/75">
                    {{ __('orders.payment_method.'.$order->payment_method) }}
                    <span class="mt-1 block text-[0.75rem] text-charcoal/65">{{ $order->payment_status->label() }}</span>
                </p>
            </div>

            <div>
                <h2 class="eyebrow">{{ __('orders.history.title') }}</h2>
                <ol class="mt-3 space-y-3">
                    @foreach ($order->statusHistory as $entry)
                        <li class="text-[0.8125rem]">
                            <span class="block">{{ $entry->to_status->label() }}</span>
                            <span class="tnum block text-[0.75rem] text-charcoal/65">{{ $entry->created_at->isoFormat('LL — HH:mm') }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <div class="mt-12 flex flex-wrap gap-3 border-t border-charcoal/12 pt-8">
            <a href="{{ route('shop.index') }}" class="btn btn-outline">{{ __('common.actions.continue_shopping') }}</a>
            @auth
                <a href="{{ route('account.orders') }}" class="btn btn-outline">{{ __('orders.labels.orders') }}</a>
            @endauth
        </div>
    </div>
</x-layouts.app>
