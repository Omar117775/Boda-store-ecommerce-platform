@use('App\Support\Money')

@php
    $orders = auth()->user()->orders()->with('items')->paginate(10);
@endphp

<x-layouts.account :heading="__('orders.labels.orders')">

    @if ($orders->isEmpty())
        <div class="border-y border-charcoal/12 py-20 text-center">
            <p class="font-display text-xl">{{ __('orders.empty.title') }}</p>
            <p class="mt-2 text-sm text-charcoal/65">{{ __('orders.empty.text') }}</p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary mt-7">{{ __('common.actions.shop_now') }}</a>
        </div>
    @else
        <ul class="divide-y divide-charcoal/10 border-y border-charcoal/12">
            @foreach ($orders as $order)
                <li class="py-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <a href="{{ route('account.orders.show', $order->order_number) }}"
                               class="tnum font-display text-lg transition-colors hover:text-copper">
                                {{ $order->order_number }}
                            </a>
                            <p class="tnum mt-1 text-[0.75rem] text-charcoal/65">
                                {{ __('orders.labels.placed_on') }} {{ $order->placed_at?->isoFormat('LL') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-5">
                            <span class="badge badge-soft">{{ $order->status->label() }}</span>
                            <span class="tnum text-base font-medium">{{ Money::format($order->grand_total) }}</span>
                        </div>
                    </div>

                    {{-- Item thumbnails --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @foreach ($order->items->take(5) as $item)
                            <div class="w-12 shrink-0 bg-ivory-200">
                                @if ($item->image_path)
                                    <img src="{{ Storage::disk('public')->url($item->image_path) }}" alt=""
                                         width="48" height="60" loading="lazy" class="aspect-[4/5] w-full object-cover">
                                @endif
                            </div>
                        @endforeach

                        @if ($order->items->count() > 5)
                            <span class="tnum text-[0.75rem] text-charcoal/65">+{{ $order->items->count() - 5 }}</span>
                        @endif

                        <a href="{{ route('account.orders.show', $order->order_number) }}"
                           class="link-underline ms-auto text-[0.8125rem] text-copper">
                            {{ __('common.actions.view_details') }}
                        </a>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($orders->hasPages())
            <div class="mt-8">{{ $orders->links('components.ui.pagination') }}</div>
        @endif
    @endif
</x-layouts.account>
