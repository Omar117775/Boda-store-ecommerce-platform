@use('App\Support\Money')

<div @class([
    'shell grid gap-10',
    'pb-20 lg:grid-cols-2 lg:gap-16 lg:pb-28' => ! $compact,
    'gap-6 pb-8 md:grid-cols-2' => $compact,
])>

    {{-- ------------------------------------------------------------- Gallery --}}
    <div @class(['lg:sticky lg:top-[calc(var(--header-height)+1.5rem)] lg:self-start' => ! $compact])>

        <div class="flex flex-col-reverse gap-4 md:flex-row">

            {{-- Thumbnails --}}
            @if (! $compact && $product->images->count() > 1)
                <ul class="flex gap-3 overflow-x-auto no-scrollbar md:w-20 md:flex-col md:overflow-visible">
                    @foreach ($product->images as $index => $image)
                        <li class="shrink-0">
                            <button type="button"
                                    wire:click="$set('activeImage', {{ $index }})"
                                    class="block w-16 overflow-hidden border transition-colors md:w-full
                                           {{ $activeImage === $index ? 'border-copper' : 'border-transparent hover:border-charcoal/25' }}"
                                    aria-label="{{ __('shop.product.gallery_of', ['current' => $index + 1, 'total' => $product->images->count()]) }}">
                                <img src="{{ Storage::disk('public')->url($image->path) }}"
                                     alt="" width="80" height="100" loading="lazy"
                                     class="aspect-[4/5] w-full object-cover">
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Main image with cursor zoom --}}
            <div class="min-w-0 flex-1">
                @php $image = $product->images[$activeImage] ?? $product->images->first(); @endphp

                @if ($image)
                    <figure @class(['media-frame cursor-zoom-in', 'aspect-[4/5]' => ! $compact, 'aspect-[4/3] md:aspect-[4/5]' => $compact]) data-zoom>
                        <picture>
                            @if ($webp = \App\Support\Media::webpUrl($image->path))
                                <source srcset="{{ $webp }}" type="image/webp">
                            @endif
                            <img wire:key="main-{{ $image->id }}"
                                 src="{{ Storage::disk('public')->url($image->path) }}"
                                 alt="{{ $image->alt ?: $product->name }}"
                                 width="1200" height="1500"
                                 fetchpriority="high" decoding="async"
                                 class="boda-fade-in h-full w-full object-cover transition-transform duration-200 ease-out">
                        </picture>

                        <figcaption class="pointer-events-none absolute bottom-3 end-3 bg-ivory/85 px-2.5 py-1 text-[0.625rem] tracking-wide backdrop-blur-sm">
                            <span class="hidden pointer-fine:inline">{{ __('shop.product.zoom_hint') }}</span>
                            <span class="pointer-fine:hidden">{{ __('shop.product.zoom_hint_touch') }}</span>
                        </figcaption>
                    </figure>
                @else
                    <div class="media-frame aspect-[4/5]"></div>
                @endif
            </div>
        </div>
    </div>

    {{-- --------------------------------------------------------------- Detail --}}
    <div class="flex flex-col">

        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" @class(['hidden' => $compact])>
            <ol class="flex flex-wrap items-center gap-1.5 text-[0.75rem] text-charcoal/65">
                <li><a href="{{ route('home') }}" class="tap-target transition-colors hover:text-copper">{{ __('shop.product.breadcrumb_home') }}</a></li>
                <li aria-hidden="true" class="rtl:rotate-180">/</li>
                <li><a href="{{ route('shop.index') }}" class="tap-target transition-colors hover:text-copper">{{ __('shop.title') }}</a></li>
                @if ($product->category)
                    <li aria-hidden="true" class="rtl:rotate-180">/</li>
                    <li>
                        <a href="{{ route('categories.show', $product->category->slug) }}"
                           class="tap-target transition-colors hover:text-copper">{{ $product->category->name }}</a>
                    </li>
                @endif
            </ol>
        </nav>

        @if ($compact)
            <h2 class="font-display text-2xl leading-tight">{{ $product->name }}</h2>
        @else
            <h1 class="mt-5 font-display text-[clamp(1.875rem,3.6vw,3rem)] leading-[1.08]">{{ $product->name }}</h1>
        @endif

        @if ($product->reviews_count > 0)
            <a href="{{ $compact ? route('products.show', $product->slug).'#reviews' : '#reviews' }}" class="tap-target mt-3 inline-flex items-center gap-2 text-[0.8125rem] text-charcoal/65 transition-colors hover:text-copper">
                <x-ui.stars :rating="$product->rating_avg" style="font-size: 0.875rem" />
                <span class="tnum">{{ $product->reviews_count === 1
                    ? __('shop.product.rating_count_one')
                    : __('shop.product.rating_count', ['count' => $product->reviews_count]) }}</span>
            </a>
        @endif

        {{-- Price --}}
        <div class="mt-6 flex flex-wrap items-baseline gap-3">
            <span class="tnum font-display text-3xl {{ $this->currentComparePrice ? 'text-copper' : '' }}">
                {{ Money::format($this->currentPrice) }}
            </span>

            @if ($this->currentComparePrice)
                <span class="tnum text-lg text-charcoal/65 line-through">{{ Money::format($this->currentComparePrice) }}</span>
                <span class="badge badge-sale tnum" dir="ltr">
                    −{{ (int) round((($this->currentComparePrice - $this->currentPrice) / $this->currentComparePrice) * 100) }}%
                </span>
            @endif
        </div>

        @if ($product->short_description)
            <p class="mt-5 max-w-prose text-[0.9375rem] leading-relaxed text-charcoal/75">{{ $product->short_description }}</p>
        @endif

        {{-- Options --}}
        @if ($product->has_variants)
            <div class="mt-9 space-y-7">
                @foreach ($product->options as $option)
                    <fieldset wire:key="option-{{ $option->id }}">
                        <legend class="field-label">
                            {{ $option->name }}
                            @php $chosen = $option->values->firstWhere('id', $selected[$option->id] ?? null); @endphp
                            @if ($chosen)
                                <span class="ms-1 normal-case tracking-normal text-charcoal">— {{ $chosen->value }}</span>
                            @endif
                        </legend>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($option->values as $value)
                                @php
                                    $isSelected = ($selected[$option->id] ?? null) === $value->id;
                                    $isSelectable = in_array($value->id, $selectableValueIds, true);
                                @endphp

                                @if ($option->display_type === 'swatch' && $value->hex_color)
                                    <button type="button"
                                            wire:click="selectOption({{ $option->id }}, {{ $value->id }})"
                                            @class([
                                                'group/sw relative grid h-10 w-10 place-items-center border transition-all duration-300',
                                                'border-copper ring-1 ring-copper ring-offset-2 ring-offset-ivory' => $isSelected,
                                                'border-charcoal/20 hover:border-charcoal/45' => ! $isSelected && $isSelectable,
                                                'border-charcoal/10 opacity-35' => ! $isSelectable,
                                            ])
                                            @disabled(! $isSelectable)
                                            title="{{ $value->value }}"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                                        <span class="block h-7 w-7" style="background-color: {{ $value->hex_color }}"></span>
                                        <span class="sr-only">{{ $value->value }}</span>
                                        @unless ($isSelectable)
                                            <span aria-hidden="true" class="absolute inset-0 grid place-items-center">
                                                <span class="h-px w-full rotate-45 bg-charcoal/40"></span>
                                            </span>
                                        @endunless
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="selectOption({{ $option->id }}, {{ $value->id }})"
                                            @class([
                                                'relative min-w-[3.5rem] border px-3.5 py-2 text-[0.8125rem] transition-all duration-300',
                                                'border-copper bg-copper text-ivory' => $isSelected,
                                                'border-charcoal/20 hover:border-charcoal/50' => ! $isSelected && $isSelectable,
                                                'border-charcoal/10 text-charcoal/30 line-through' => ! $isSelectable,
                                            ])
                                            @disabled(! $isSelectable)
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                                        {{ $value->value }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        @endif

        {{-- Stock --}}
        <div class="mt-7 flex items-center gap-2 text-[0.8125rem]">
            @if ($product->has_variants && ! $variant)
                <span class="text-charcoal/65">{{ __('shop.product.select_all_options') }}</span>
            @elseif ($this->availableStock <= 0)
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-charcoal/40"></span>
                <span class="text-charcoal/65">{{ __('common.labels.out_of_stock') }}</span>
            @elseif ($this->availableStock <= $product->low_stock_threshold)
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-copper"></span>
                <span class="tnum text-copper">{{ __('common.labels.low_stock', ['count' => $this->availableStock]) }}</span>
            @else
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-forest"></span>
                <span class="text-forest">{{ __('common.labels.in_stock') }}</span>
            @endif
        </div>

        {{-- Quantity + add to cart --}}
        <div class="mt-6 flex flex-wrap items-stretch gap-3">
            <div class="inline-flex items-center border border-charcoal/20">
                <button type="button" wire:click="decrementQuantity"
                        class="grid h-[3.25rem] w-11 place-items-center transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                        @disabled($quantity <= 1) aria-label="−">−</button>

                <input type="number" wire:model.live.blur="quantity" min="1"
                       class="tnum h-[3.25rem] w-12 border-0 bg-transparent text-center text-sm focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                       aria-label="{{ __('common.labels.quantity') }}">

                <button type="button" wire:click="incrementQuantity"
                        class="grid h-[3.25rem] w-11 place-items-center transition-colors hover:bg-charcoal/5 disabled:opacity-30"
                        @disabled($quantity >= min($this->availableStock, 99)) aria-label="+">+</button>
            </div>

            <button type="button"
                    wire:click="addToCart"
                    @click="$dispatch('boda:added-to-cart', { image: $el.closest('.shell')?.querySelector('figure img') })"
                    class="btn btn-primary h-[3.25rem] min-w-[12rem] flex-1"
                    @disabled(! $this->canAdd)>
                <span wire:loading.remove wire:target="addToCart">
                    {{ $this->canAdd ? __('common.actions.add_to_cart') : __('common.labels.out_of_stock') }}
                </span>
                <span wire:loading wire:target="addToCart" class="flex items-center gap-2">
                    <span class="h-3 w-3 animate-spin rounded-full border border-ivory/60 border-t-transparent"></span>
                    {{ __('common.actions.adding') }}
                </span>
            </button>
        </div>

        @if ($compact)
            <a href="{{ route('products.show', $product->slug) }}" class="link-underline mt-6 self-start text-sm text-copper">
                {{ __('common.actions.view_details') }}
            </a>
        @else
        {{-- Meta --}}
        <dl class="mt-8 grid gap-x-8 gap-y-2 border-t border-charcoal/10 pt-6 text-[0.8125rem] sm:grid-cols-2">
            <div class="flex gap-2">
                <dt class="text-charcoal/65">{{ __('shop.product.sku') }}</dt>
                <dd class="tnum">{{ $variant?->sku ?? $product->sku }}</dd>
            </div>
            @if ($product->category)
                <div class="flex gap-2">
                    <dt class="text-charcoal/65">{{ __('shop.product.category') }}</dt>
                    <dd><a href="{{ route('categories.show', $product->category->slug) }}" class="tap-target link-underline">{{ $product->category->name }}</a></dd>
                </div>
            @endif
        </dl>

        {{-- Accordions --}}
        <div class="mt-8 divide-y divide-charcoal/10 border-y border-charcoal/10" x-data="{ open: 'overview' }">
            @php
                $panels = array_filter([
                    'overview' => $product->description ? ['label' => __('shop.product.overview')] : null,
                    'specifications' => $product->specifications->isNotEmpty() ? ['label' => __('shop.product.specifications')] : null,
                    'shipping' => ['label' => __('shop.product.shipping')],
                ]);
            @endphp

            @foreach ($panels as $key => $panel)
                <div>
                    <button type="button" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                            class="flex w-full items-center justify-between py-4 text-start text-sm font-medium"
                            :aria-expanded="open === '{{ $key }}'">
                        {{ $panel['label'] }}
                        <svg class="h-3 w-3 shrink-0 transition-transform duration-300"
                             :class="open === '{{ $key }}' && 'rotate-45'"
                             viewBox="0 0 12 12" fill="none" aria-hidden="true">
                            <path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="1.2"/>
                        </svg>
                    </button>

                    <div x-show="open === '{{ $key }}'" x-collapse x-cloak>
                        <div class="pb-6 text-[0.875rem] leading-relaxed text-charcoal/75">
                            @if ($key === 'overview')
                                <p>{{ $product->description }}</p>
                            @elseif ($key === 'specifications')
                                <dl class="divide-y divide-charcoal/8">
                                    @foreach ($product->specifications as $spec)
                                        <div class="flex justify-between gap-6 py-2.5">
                                            <dt class="text-charcoal/65">{{ $spec->label }}</dt>
                                            <dd class="text-end">{{ $spec->value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @else
                                <ul class="space-y-2">
                                    <li>{{ __('common.footer.payment_note') }}</li>
                                    <li>{{ \App\Models\Setting::get('shipping.notice_'.app()->getLocale()) }}</li>
                                    <li>
                                        <a href="{{ route('pages.show', 'shipping-policy') }}" class="link-underline text-copper">{{ __('common.actions.read_more') }}</a>
                                    </li>
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
