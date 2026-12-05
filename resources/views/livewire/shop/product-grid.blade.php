<div class="shell pb-24" x-data="{ filtersOpen: false }">

    <div class="grid gap-10 lg:grid-cols-[16rem_1fr] lg:gap-14">

        {{-- ------------------------------------------------------------- Filters --}}
        <aside class="lg:sticky lg:top-[calc(var(--header-height)+2rem)] lg:self-start">

            {{-- Mobile toggle --}}
            <button type="button" @click="filtersOpen = !filtersOpen"
                    class="btn btn-outline w-full lg:hidden"
                    :aria-expanded="filtersOpen">
                {{ __('shop.filters.title') }}
                @if (count($activeFilters) > 0)
                    <span class="tnum ms-1 rounded-full bg-copper px-1.5 py-0.5 text-[0.625rem] text-ivory">{{ count($activeFilters) }}</span>
                @endif
            </button>

            <div x-show="filtersOpen || window.innerWidth >= 1024"
                 x-collapse.duration.400ms
                 class="mt-6 space-y-8 lg:mt-0 lg:!block lg:!h-auto">

                {{-- Search --}}
                <div>
                    <label for="grid-search" class="field-label">{{ __('common.actions.search') }}</label>
                    <div class="relative">
                        <input id="grid-search" type="search"
                               wire:model.live.debounce.400ms="search"
                               placeholder="{{ __('common.search.placeholder') }}"
                               class="field pe-6">
                        <span wire:loading wire:target="search"
                              class="absolute end-0 top-2.5 h-3 w-3 animate-spin rounded-full border border-copper border-t-transparent"></span>
                    </div>
                </div>

                {{-- Categories --}}
                @unless ($this->lockedCategory)
                    <div>
                        <p class="field-label">{{ __('shop.filters.category') }}</p>
                        <ul class="lg:space-y-1.5">
                            <li>
                                <button type="button" wire:click="$set('categorySlug', '')"
                                        class="flex w-full items-baseline justify-between py-1.5 text-start text-sm transition-colors lg:py-0 hover:text-copper {{ $categorySlug === '' ? 'font-medium text-copper' : 'text-charcoal/75' }}">
                                    {{ __('common.nav.all_products') }}
                                </button>
                            </li>

                            @foreach ($categories as $category)
                                <li>
                                    <button type="button" wire:click="$set('categorySlug', '{{ $category->slug }}')"
                                            class="flex w-full items-baseline justify-between gap-2 py-1.5 text-start text-sm transition-colors lg:py-0 hover:text-copper {{ $categorySlug === $category->slug ? 'font-medium text-copper' : 'text-charcoal/75' }}">
                                        <span>{{ $category->name }}</span>
                                        <span class="tnum text-[0.6875rem] text-charcoal/65">{{ $category->products_count }}</span>
                                    </button>

                                    @if ($category->children->isNotEmpty())
                                        <ul class="ps-3 lg:mt-1.5 lg:space-y-1">
                                            @foreach ($category->children as $child)
                                                <li>
                                                    <button type="button" wire:click="$set('categorySlug', '{{ $child->slug }}')"
                                                            class="block w-full py-1.5 text-start text-[0.8125rem] transition-colors lg:py-0 hover:text-copper {{ $categorySlug === $child->slug ? 'font-medium text-copper' : 'text-charcoal/65' }}">
                                                        {{ $child->name }}
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endunless

                {{-- Price --}}
                <div>
                    <p class="field-label">{{ __('shop.filters.price') }} ({{ __('common.currency') }})</p>
                    <div class="flex items-center gap-3">
                        <input type="number" min="0" inputmode="numeric"
                               wire:model.live.debounce.700ms="minPrice"
                               placeholder="{{ __('shop.filters.price_min') }}"
                               class="field tnum w-full" aria-label="{{ __('shop.filters.price_min') }}">
                        <span class="text-charcoal/30">—</span>
                        <input type="number" min="0" inputmode="numeric"
                               wire:model.live.debounce.700ms="maxPrice"
                               placeholder="{{ __('shop.filters.price_max') }}"
                               class="field tnum w-full" aria-label="{{ __('shop.filters.price_max') }}">
                    </div>
                </div>

                {{-- Availability --}}
                <div>
                    <p class="field-label">{{ __('shop.filters.availability') }}</p>
                    <div class="space-y-2.5">
                        <label class="flex cursor-pointer items-center gap-2.5 py-1.5 text-sm lg:py-0">
                            <input type="checkbox" wire:model.live="inStock"
                                   class="h-4 w-4 shrink-0 rounded-none border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
                            <span>{{ __('shop.filters.in_stock_only') }}</span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-2.5 py-1.5 text-sm lg:py-0">
                            <input type="checkbox" wire:model.live="onSale"
                                   class="h-4 w-4 shrink-0 rounded-none border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
                            <span>{{ __('shop.filters.on_sale_only') }}</span>
                        </label>
                    </div>
                </div>

                @if (count($activeFilters) > 0)
                    <button type="button" wire:click="clearFilters" class="link-underline text-[0.8125rem] text-copper">
                        {{ __('shop.filters.clear') }}
                    </button>
                @endif

                {{-- The panel is long on a phone: a way straight to the results. --}}
                <button type="button" class="btn btn-primary fixed inset-x-5 bottom-4 z-30 shadow-xl lg:hidden"
                        x-show="filtersOpen" x-cloak
                        @click="filtersOpen = false; setTimeout(() => $refs.results.scrollIntoView({ behavior: 'smooth' }), 450)">
                    {{ __('shop.filters.show_results', ['count' => $products->total()]) }}
                </button>
            </div>
        </aside>

        {{-- ---------------------------------------------------------------- Grid --}}
        <div class="min-w-0 scroll-mt-[calc(var(--header-height)+0.5rem)]" x-ref="results" data-results>

            {{-- Toolbar --}}
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-charcoal/10 pb-5">
                <p class="tnum text-[0.8125rem] text-charcoal/65" aria-live="polite">
                    {{ $products->total() === 1
                        ? __('common.labels.result')
                        : __('common.labels.results', ['count' => $products->total()]) }}
                </p>

                <div class="flex items-center gap-2">
                    <label for="grid-sort" class="text-[0.8125rem] text-charcoal/65">{{ __('shop.sort.label') }}</label>
                    <select id="grid-sort" wire:model.live="sort" class="field w-auto py-1 text-[0.8125rem]">
                        <option value="featured">{{ __('shop.sort.featured') }}</option>
                        <option value="newest">{{ __('shop.sort.newest') }}</option>
                        <option value="price_asc">{{ __('shop.sort.price_asc') }}</option>
                        <option value="price_desc">{{ __('shop.sort.price_desc') }}</option>
                        <option value="popular">{{ __('shop.sort.popular') }}</option>
                        <option value="rating">{{ __('shop.sort.rating') }}</option>
                    </select>
                </div>
            </div>

            {{-- Applied filter chips --}}
            @if (count($activeFilters) > 0)
                <ul class="mt-5 flex flex-wrap items-center gap-2">
                    @foreach ($activeFilters as $filter)
                        <li>
                            <button type="button" wire:click="removeFilter('{{ $filter['key'] }}')"
                                    class="inline-flex items-center gap-2 border border-charcoal/18 px-3 py-1.5 text-[0.75rem] transition-colors hover:border-copper hover:text-copper">
                                {{ $filter['label'] }}
                                <svg class="h-2.5 w-2.5" viewBox="0 0 10 10" fill="none" aria-hidden="true">
                                    <path d="m1 1 8 8M9 1 1 9" stroke="currentColor" stroke-width="1.2"/>
                                </svg>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Products --}}
            <div wire:loading.class="opacity-45" wire:target="search,sort,categorySlug,minPrice,maxPrice,onSale,inStock,gotoPage,nextPage,previousPage"
                 class="transition-opacity duration-300">

                @if ($products->isEmpty())
                    <div class="flex flex-col items-center justify-center py-24 text-center">
                        <span aria-hidden="true" class="font-display text-5xl text-charcoal/15">—</span>
                        <h2 class="mt-5 font-display text-2xl">{{ __('shop.empty.title') }}</h2>
                        <p class="mt-3 max-w-sm text-sm text-charcoal/65">{{ __('shop.empty.text') }}</p>

                        @if (count($activeFilters) > 0)
                            <button type="button" wire:click="clearFilters" class="btn btn-outline mt-7">
                                {{ __('shop.filters.clear') }}
                            </button>
                        @endif
                    </div>
                @else
                    <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-11 md:grid-cols-3 md:gap-x-7 md:gap-y-14">
                        @foreach ($products as $index => $product)
                            <x-product.card :product="$product"
                                            :eager="$index < 3"
                                            wire:key="product-{{ $product->id }}" />
                        @endforeach
                    </div>

                    @if ($products->hasPages())
                        <div class="mt-16 border-t border-charcoal/10 pt-8">
                            {{ $products->links('components.ui.pagination') }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
