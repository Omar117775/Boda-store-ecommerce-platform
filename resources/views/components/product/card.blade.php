@props([
    'product',
    'eager' => false,
    'showCategory' => true,
    'aspect' => 'aspect-[4/5]',
])

@use('App\Support\Money')

@php
    $primary = $product->primaryImage;
    $secondary = $product->images->where('id', '!=', $primary?->id)->first();
    $url = route('products.show', $product->slug);
@endphp

<article x-data {{ $attributes->merge(['class' => 'group/card relative flex flex-col']) }}>

    <div class="relative">
    <a href="{{ $url }}" class="block focus-visible:outline-offset-4" tabindex="-1" aria-hidden="true">
        <div class="media-frame {{ $aspect }}">
            @if ($primary)
                <picture>
                    @if ($webp = \App\Support\Media::webpUrl($primary->path))
                        <source srcset="{{ $webp }}" type="image/webp">
                    @endif
                    <img src="{{ Storage::disk('public')->url($primary->path) }}"
                         alt="{{ $primary->alt ?: $product->name }}"
                         width="800" height="1000"
                         loading="{{ $eager ? 'eager' : 'lazy' }}"
                         fetchpriority="{{ $eager ? 'high' : 'auto' }}"
                         decoding="async"
                         class="media-primary">
                </picture>

                @if ($secondary)
                    <img src="{{ Storage::disk('public')->url($secondary->path) }}"
                         alt=""
                         width="800" height="1000"
                         loading="lazy" decoding="async" aria-hidden="true"
                         class="media-hover">
                @endif
            @endif

            {{-- Badges --}}
            <div class="pointer-events-none absolute start-3 top-3 flex flex-col items-start gap-1.5">
                @if (! $product->is_in_stock)
                    <span class="badge badge-out">{{ __('common.labels.sold_out') }}</span>
                @elseif ($product->is_on_sale)
                    <span class="badge badge-sale tnum" dir="ltr">−{{ $product->discount_percentage }}%</span>
                @endif

                @if ($product->is_new_arrival && $product->is_in_stock)
                    <span class="badge badge-new">{{ __('common.labels.new') }}</span>
                @endif
            </div>

        </div>
    </a>

        {{-- Quick view for touch: a small button above the card-wide tap area. --}}
        <button type="button"
                @click="$dispatch('open-quick-view', { slug: '{{ $product->slug }}' })"
                class="absolute bottom-2 end-2 z-10 grid h-11 w-11 place-items-center bg-ivory/95 text-charcoal shadow-sm active:bg-forest active:text-ivory pointer-fine:lg:hidden"
                aria-label="{{ __('common.actions.quick_view') }}: {{ $product->name }}">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M2 10s2.8-5 8-5 8 5 8 5-2.8 5-8 5-8-5-8-5Z" stroke="currentColor" stroke-width="1.2"/>
                <circle cx="10" cy="10" r="2.4" stroke="currentColor" stroke-width="1.2"/>
            </svg>
        </button>

        {{-- Quick view, pointer devices --}}
        <div class="pointer-events-none absolute inset-x-3 bottom-3 hidden translate-y-2 opacity-0 transition-all duration-500 ease-[var(--ease-editorial)] group-hover/card:translate-y-0 group-hover/card:opacity-100 focus-within:translate-y-0 focus-within:opacity-100 lg:block">
            <button type="button"
                    @click="$dispatch('open-quick-view', { slug: '{{ $product->slug }}' })"
                    class="pointer-events-auto w-full bg-ivory/95 py-3 text-[0.6875rem] font-medium uppercase tracking-[0.14em] backdrop-blur-sm transition-colors hover:bg-forest hover:text-ivory rtl:text-xs rtl:normal-case rtl:tracking-normal">
                {{ __('common.actions.quick_view') }}
            </button>
        </div>
    </div>

    <div class="flex flex-1 flex-col pt-4">
        @if ($showCategory && $product->category)
            <p class="text-[0.6875rem] uppercase tracking-[0.14em] text-charcoal/65 rtl:tracking-normal rtl:text-xs rtl:normal-case">
                {{ $product->category->name }}
            </p>
        @endif

        <h3 class="mt-1.5 font-display text-[1.0625rem] leading-snug">
            <a href="{{ $url }}" class="transition-colors hover:text-copper">
                <span class="absolute inset-0 lg:hidden" aria-hidden="true"></span>
                {{ $product->name }}
            </a>
        </h3>

        @if ($product->reviews_count > 0)
            <div class="mt-1.5 flex items-center gap-1.5">
                <x-ui.stars :rating="$product->rating_avg" style="font-size: 0.75rem" />
                <span class="tnum text-[0.6875rem] text-charcoal/65">({{ $product->reviews_count }})</span>
            </div>
        @endif

        <div class="mt-2.5 flex items-baseline gap-2.5">
            <span class="tnum text-[0.9375rem] font-medium {{ $product->is_on_sale ? 'text-copper' : '' }}">
                {{ Money::format($product->effective_price) }}
            </span>

            @if ($product->is_on_sale)
                <span class="tnum text-[0.8125rem] text-charcoal/65 line-through">
                    {{ Money::format($product->price) }}
                </span>
            @endif
        </div>

        @if ($product->is_low_stock)
            <p class="tnum mt-1.5 text-[0.6875rem] text-copper">
                {{ __('common.labels.low_stock', ['count' => $product->available_stock]) }}
            </p>
        @endif
    </div>
</article>
