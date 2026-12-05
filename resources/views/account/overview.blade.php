@use('App\Support\Money')

@php
    $user = auth()->user();
    $recentOrders = $user->orders()->with('items')->limit(3)->get();
    $ordersCount = $user->orders()->count();
    $address = $user->defaultAddress();
@endphp

<x-layouts.account :heading="__('account.title')">

    {{-- Stats --}}
    <div class="grid gap-px overflow-hidden border border-charcoal/12 bg-charcoal/12 sm:grid-cols-3">
        <div class="bg-ivory p-5">
            <p class="eyebrow">{{ __('account.overview.total_orders') }}</p>
            <p class="tnum mt-2 font-display text-3xl">{{ $ordersCount }}</p>
        </div>
        <div class="bg-ivory p-5">
            <p class="eyebrow">{{ __('orders.labels.total') }}</p>
            <p class="tnum mt-2 font-display text-3xl">
                {{ Money::format($user->orders()->revenueBearing()->sum('grand_total')) }}
            </p>
        </div>
        <div class="bg-ivory p-5">
            <p class="eyebrow">{{ __('account.overview.default_address') }}</p>
            @if ($address)
                <p class="mt-2 text-[0.8125rem] leading-relaxed text-charcoal/75">
                    <bdi>{{ $address->street_address }}</bdi><br>{{ $address->city }}, {{ $address->governorate?->name }}
                </p>
            @else
                <p class="mt-2 text-[0.8125rem] text-charcoal/65">{{ __('account.overview.no_address') }}</p>
                <a href="{{ route('account.addresses') }}" class="tap-target link-underline mt-2 inline-block text-[0.8125rem] text-copper">
                    {{ __('account.overview.add_address') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Recent orders --}}
    <section class="mt-12">
        <div class="flex items-baseline justify-between border-b border-charcoal/12 pb-4">
            <h2 class="font-display text-xl">{{ __('account.overview.recent_orders') }}</h2>
            @if ($ordersCount > 0)
                <a href="{{ route('account.orders') }}" class="link-underline text-[0.8125rem] text-copper">
                    {{ __('common.actions.view_all') }}
                </a>
            @endif
        </div>

        @if ($recentOrders->isEmpty())
            <div class="py-14 text-center">
                <p class="font-display text-lg">{{ __('orders.empty.title') }}</p>
                <p class="mt-2 text-sm text-charcoal/65">{{ __('orders.empty.text') }}</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary mt-6">{{ __('common.actions.shop_now') }}</a>
            </div>
        @else
            <ul class="divide-y divide-charcoal/10">
                @foreach ($recentOrders as $order)
                    <li class="flex flex-wrap items-center justify-between gap-4 py-5">
                        <div>
                            <a href="{{ route('account.orders.show', $order->order_number) }}"
                               class="tnum font-display text-base transition-colors hover:text-copper">
                                {{ $order->order_number }}
                            </a>
                            <p class="tnum mt-1 text-[0.75rem] text-charcoal/65">
                                {{ $order->placed_at?->isoFormat('LL') }} · {{ $order->items_count }} {{ __('orders.labels.items') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-5">
                            <span class="badge badge-soft">{{ $order->status->label() }}</span>
                            <span class="tnum text-sm font-medium">{{ Money::format($order->grand_total) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.account>
