@use('App\Support\Money')

<div x-data="{ open: false }"
     @open-search.window="open = true; $nextTick(() => $refs.input?.focus())"
     @keydown.escape.window="open = false"
     x-effect="window.boda?.setScrollLock(open)"
     class="relative z-[75]">

    <div x-cloak x-show="open"
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="open = false"
         class="fixed inset-0 bg-charcoal/50 backdrop-blur-[3px]"></div>

    <div x-cloak x-show="open"
         x-transition:enter="transition ease-[var(--ease-editorial)] duration-450"
         x-transition:enter-start="opacity-0 -translate-y-6"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-3"
         class="fixed inset-x-0 top-0 max-h-[85vh] overflow-y-auto bg-ivory"
         role="dialog" aria-modal="true" aria-label="{{ __('common.search.title') }}" x-trap="open">

        <div class="shell py-8">
            {{-- Input --}}
            <div class="flex items-center gap-4 border-b border-charcoal/15 pb-4">
                <svg class="h-5 w-5 shrink-0 text-charcoal/40" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <circle cx="9" cy="9" r="6.25" stroke="currentColor" stroke-width="1.3"/>
                    <path d="m13.75 13.75 3.5 3.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                </svg>

                <input x-ref="input" type="search"
                       wire:model.live.debounce.350ms="term"
                       @keydown.enter="if ($event.target.value.trim()) window.location.href = '{{ route('shop.index') }}?q=' + encodeURIComponent($event.target.value.trim())"
                       placeholder="{{ __('common.search.placeholder') }}"
                       class="w-full border-0 bg-transparent py-2 font-display text-2xl placeholder:text-charcoal/30 focus:outline-none md:text-3xl"
                       aria-label="{{ __('common.search.title') }}">

                <span wire:loading wire:target="term"
                      class="h-4 w-4 shrink-0 animate-spin rounded-full border border-copper border-t-transparent"></span>

                <button type="button" @click="open = false"
                        class="grid h-10 w-10 shrink-0 place-items-center transition-colors hover:text-copper"
                        aria-label="{{ __('common.actions.close') }}">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="m2 2 12 12M14 2 2 14" stroke="currentColor" stroke-width="1.3"/>
                    </svg>
                </button>
            </div>

            {{-- Results --}}
            <div class="mt-8">
                @if (mb_strlen(trim($term)) >= 2)
                    @if ($products->isEmpty() && $categories->isEmpty())
                        <div class="py-12 text-center">
                            <p class="font-display text-xl">{{ __('common.search.empty', ['term' => $term]) }}</p>
                            <p class="mt-2 text-sm text-charcoal/65">{{ __('common.search.empty_hint') }}</p>
                        </div>
                    @else
                        @if ($categories->isNotEmpty())
                            <div class="mb-8">
                                <p class="eyebrow">{{ __('common.nav.categories') }}</p>
                                <ul class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($categories as $category)
                                        <li>
                                            <a href="{{ route('categories.show', $category->slug) }}"
                                               class="inline-block border border-charcoal/18 px-3.5 py-2 text-sm transition-colors hover:border-copper hover:text-copper">
                                                {{ $category->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($products->isNotEmpty())
                            <p class="eyebrow">{{ __('shop.title') }}</p>
                            <ul class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($products as $product)
                                    <li wire:key="search-{{ $product->id }}">
                                        <a href="{{ route('products.show', $product->slug) }}"
                                           class="group/sr flex items-center gap-4 p-2 transition-colors hover:bg-ivory-200">
                                            <div class="w-14 shrink-0 overflow-hidden bg-ivory-200">
                                                @if ($product->primaryImage)
                                                    <img src="{{ Storage::disk('public')->url($product->primaryImage->path) }}"
                                                         alt="" width="56" height="70" loading="lazy"
                                                         class="aspect-[4/5] w-full object-cover">
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-medium transition-colors group-hover/sr:text-copper">{{ $product->name }}</p>
                                                <p class="tnum mt-0.5 text-[0.75rem] text-charcoal/65">{{ Money::format($product->effective_price) }}</p>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <a href="{{ route('shop.index', ['q' => $term]) }}" class="link-underline mt-6 inline-block text-sm text-copper">
                                {{ __('common.actions.view_all') }}
                            </a>
                        @endif
                    @endif
                @else
                    <p class="eyebrow">{{ __('common.search.popular') }}</p>
                    <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4">
                        @foreach ($popular as $product)
                            <li wire:key="popular-{{ $product->id }}">
                                <a href="{{ route('products.show', $product->slug) }}" class="group/pop block">
                                    <div class="media-frame aspect-[4/5]">
                                        @if ($product->primaryImage)
                                            <img src="{{ Storage::disk('public')->url($product->primaryImage->path) }}"
                                                 alt="" width="300" height="375" loading="lazy"
                                                 class="h-full w-full object-cover transition-transform duration-700 group-hover/pop:scale-105">
                                        @endif
                                    </div>
                                    <p class="mt-2.5 truncate text-[0.8125rem]">{{ $product->name }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
