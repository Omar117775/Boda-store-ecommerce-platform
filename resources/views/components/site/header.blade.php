@props(['theme' => 'light'])

@php
    use App\Models\Category;

    $navCategories = Category::active()
        ->roots()
        ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
        ->withTreeProductCount()
        ->orderBy('sort_order')
        ->get();

    $locale = app()->getLocale();
    $other = $locale === 'ar' ? 'en' : 'ar';
@endphp

{{-- The wrapper holds the shared Alpine state. `contents` keeps the header sticky.
     The drawer and search overlay must live outside <header>: its backdrop
     filter would otherwise trap their fixed positioning inside the bar. --}}
<div x-data="bodaHeader()" class="contents">
<header data-header
        class="sticky top-0 z-40 w-full border-b border-charcoal/8 bg-ivory/92 backdrop-blur-md
               transition-[transform,background-color,box-shadow] duration-500 ease-[var(--ease-editorial)]
               [&.is-hidden]:-translate-y-full [&.is-scrolled]:shadow-[0_1px_0_0_rgba(41,39,34,0.07)]">

    <nav class="shell" aria-label="{{ __('common.nav.menu') }}">
        <div class="flex h-[var(--header-height)] items-center justify-between gap-6">

            {{-- Left: mobile menu + primary nav --}}
            <div class="flex flex-1 items-center gap-7">
                <button type="button"
                        @click="mobileOpen = true"
                        class="-ms-2 grid h-10 w-10 place-items-center lg:hidden"
                        aria-label="{{ __('common.nav.menu') }}">
                    <span class="flex w-5 flex-col gap-[5px]">
                        <span class="h-px w-full bg-charcoal"></span>
                        <span class="h-px w-full bg-charcoal"></span>
                        <span class="h-px w-3/4 bg-charcoal"></span>
                    </span>
                </button>

                <ul class="hidden items-center gap-8 lg:flex">
                    {{-- Categories mega menu --}}
                    <li class="relative"
                        @mouseenter="openMenu('categories')"
                        @mouseleave="closeMenu()">
                        <button type="button"
                                @click="toggleMenu('categories')"
                                :aria-expanded="menu === 'categories'"
                                class="flex items-center gap-1.5 py-2 text-[0.8125rem] font-medium tracking-wide transition-colors hover:text-copper">
                            {{ __('common.nav.categories') }}
                            <svg class="h-2.5 w-2.5 transition-transform duration-300"
                                 :class="menu === 'categories' && 'rotate-180'"
                                 viewBox="0 0 12 8" fill="none" aria-hidden="true">
                                <path d="M1 1.5 6 6.5l5-5" stroke="currentColor" stroke-width="1.3"/>
                            </svg>
                        </button>

                        <div x-cloak
                             x-show="menu === 'categories'"
                             x-transition:enter="transition ease-[var(--ease-editorial)] duration-400"
                             x-transition:enter-start="opacity-0 -translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="absolute inset-inline-start-0 top-full z-50 pt-3">
                            <div class="w-[46rem] border border-charcoal/10 bg-ivory p-8 shadow-[0_24px_60px_-28px_rgba(41,39,34,0.35)]">
                                <div class="grid grid-cols-3 gap-x-8 gap-y-7">
                                    @foreach ($navCategories as $category)
                                        <div>
                                            <a href="{{ route('categories.show', $category->slug) }}"
                                               class="group/cat block">
                                                <span class="font-display text-[1.0625rem] transition-colors group-hover/cat:text-copper">
                                                    {{ $category->name }}
                                                </span>
                                                <span class="tnum ms-1.5 text-[0.6875rem] text-charcoal/65">
                                                    {{ $category->products_count }}
                                                </span>
                                            </a>

                                            @if ($category->children->isNotEmpty())
                                                <ul class="mt-3 space-y-1.5">
                                                    @foreach ($category->children as $child)
                                                        <li>
                                                            <a href="{{ route('categories.show', $child->slug) }}"
                                                               class="text-[0.8125rem] text-charcoal/65 transition-colors hover:text-copper">
                                                                {{ $child->name }}
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-7 flex items-center justify-between border-t border-charcoal/10 pt-5">
                                    <a href="{{ route('shop.index') }}" class="link-underline text-[0.8125rem] font-medium">
                                        {{ __('common.nav.all_products') }}
                                    </a>
                                    <a href="{{ route('shop.index', ['sort' => 'newest']) }}"
                                       class="eyebrow transition-opacity hover:opacity-70">
                                        {{ __('common.nav.new_arrivals') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li>
                        <a href="{{ route('shop.index') }}"
                           class="py-2 text-[0.8125rem] font-medium tracking-wide transition-colors hover:text-copper">
                            {{ __('common.nav.shop') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('shop.index', ['sale' => 1]) }}"
                           class="py-2 text-[0.8125rem] font-medium tracking-wide text-copper transition-opacity hover:opacity-70">
                            {{ __('common.nav.on_sale') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('pages.show', 'about') }}"
                           class="py-2 text-[0.8125rem] font-medium tracking-wide transition-colors hover:text-copper">
                            {{ __('common.nav.about') }}
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Centre: wordmark --}}
            <a href="{{ route('home') }}" class="shrink-0 transition-opacity hover:opacity-70"
               aria-label="{{ __('common.brand') }}">
                <x-brand.logo size="md" />
            </a>

            {{-- Right: utilities --}}
            <div class="flex flex-1 items-center justify-end gap-1">
                <a href="{{ route('locale.switch', ['locale' => $other, 'redirect' => url()->full()]) }}"
                   class="hidden h-10 items-center px-3 text-[0.75rem] font-medium tracking-wide transition-colors hover:text-copper sm:inline-flex"
                   aria-label="{{ __('common.language.switch') }}">
                    {{ __('common.language.'.$other) }}
                </a>

                <button type="button"
                        @click="$dispatch('open-search')"
                        class="grid h-10 w-10 place-items-center transition-colors hover:text-copper"
                        aria-label="{{ __('common.nav.search') }}">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="9" cy="9" r="6.25" stroke="currentColor" stroke-width="1.3"/>
                        <path d="m13.75 13.75 3.5 3.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                </button>

                <a href="{{ route('account.index') }}"
                   class="hidden h-10 w-10 place-items-center transition-colors hover:text-copper sm:grid"
                   aria-label="{{ __('common.nav.account') }}">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="10" cy="6.75" r="3.25" stroke="currentColor" stroke-width="1.3"/>
                        <path d="M3.75 17c0-3.2 2.8-5.25 6.25-5.25S16.25 13.8 16.25 17" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                </a>

                <livewire:cart.trigger />
            </div>
        </div>
    </nav>
</header>

    {{-- Mobile navigation --}}
    <div x-cloak
         x-show="mobileOpen"
         @keydown.escape.window="mobileOpen = false"
         class="fixed inset-0 z-50 lg:hidden">

        <div x-show="mobileOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @click="mobileOpen = false"
             class="absolute inset-0 bg-charcoal/45 backdrop-blur-[2px]"></div>

        <div x-show="mobileOpen"
             x-transition:enter="transition-transform ease-[var(--ease-editorial)] duration-500"
             x-transition:enter-start="-translate-x-full rtl:translate-x-full"
             x-transition:enter-end="translate-x-0 rtl:translate-x-0"
             x-transition:leave="transition-transform ease-in duration-300"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full rtl:translate-x-full"
             class="absolute inset-y-0 start-0 flex w-[88%] max-w-sm flex-col bg-ivory"
             role="dialog" aria-modal="true" aria-label="{{ __('common.nav.menu') }}" x-trap="mobileOpen">

            <div class="flex h-[var(--header-height)] items-center justify-between border-b border-charcoal/10 px-6">
                <x-brand.logo size="sm" />
                <button type="button" @click="mobileOpen = false"
                        class="-me-2 grid h-10 w-10 place-items-center" aria-label="{{ __('common.actions.close') }}">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="m2 2 12 12M14 2 2 14" stroke="currentColor" stroke-width="1.3"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain px-6 py-7">
                <ul class="space-y-1">
                    @foreach ($navCategories as $category)
                        <li x-data="{ open: false }" class="border-b border-charcoal/8">
                            <div class="flex items-center justify-between">
                                <a href="{{ route('categories.show', $category->slug) }}"
                                   class="flex-1 py-4 font-display text-xl">{{ $category->name }}</a>

                                @if ($category->children->isNotEmpty())
                                    <button type="button" @click="open = !open"
                                            class="grid h-10 w-10 place-items-center"
                                            :aria-expanded="open"
                                            aria-label="{{ $category->name }}">
                                        <svg class="h-3 w-3 transition-transform duration-300" :class="open && 'rotate-45'"
                                             viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                            <path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="1.2"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            @if ($category->children->isNotEmpty())
                                <ul x-show="open" x-collapse x-cloak class="pb-4 ps-4">
                                    @foreach ($category->children as $child)
                                        <li>
                                            <a href="{{ route('categories.show', $child->slug) }}"
                                               class="block py-2 text-sm text-charcoal/70">{{ $child->name }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <ul class="mt-8 space-y-4 text-sm">
                    <li><a href="{{ route('shop.index') }}" class="link-underline">{{ __('common.nav.all_products') }}</a></li>
                    <li><a href="{{ route('shop.index', ['sale' => 1]) }}" class="link-underline text-copper">{{ __('common.nav.on_sale') }}</a></li>
                    <li><a href="{{ route('pages.show', 'about') }}" class="link-underline">{{ __('common.nav.about') }}</a></li>
                    <li><a href="{{ route('contact') }}" class="link-underline">{{ __('common.nav.contact') }}</a></li>
                    <li><a href="{{ route('faq') }}" class="link-underline">{{ __('pages.faq.title') }}</a></li>
                    <li><a href="{{ route('orders.track') }}" class="link-underline">{{ __('orders.tracking.title') }}</a></li>
                </ul>
            </div>

            <div class="flex items-center justify-between border-t border-charcoal/10 px-6 py-5">
                <a href="{{ route('account.index') }}" class="text-sm font-medium">{{ __('common.nav.account') }}</a>
                <a href="{{ route('locale.switch', ['locale' => $other, 'redirect' => url()->full()]) }}"
                   class="border border-charcoal/20 px-4 py-2 text-xs font-medium">
                    {{ __('common.language.'.$other) }}
                </a>
            </div>
        </div>
    </div>

    <livewire:search.overlay />
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => Alpine.data('bodaHeader', () => ({
        menu: null,
        mobileOpen: false,
        closeTimer: null,

        init() {
            this.$watch('mobileOpen', (value) => window.boda?.setScrollLock(value));
        },

        openMenu(name) {
            clearTimeout(this.closeTimer);
            this.menu = name;
        },

        closeMenu() {
            this.closeTimer = setTimeout(() => (this.menu = null), 120);
        },

        toggleMenu(name) {
            this.menu = this.menu === name ? null : name;
        },
    })));
</script>
@endpush
