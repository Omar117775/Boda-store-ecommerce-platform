@use('App\Support\Money')
@use('App\Models\Setting')

@php
    $hero = $heroBanners->first();
    $locale = app()->getLocale();
@endphp

<x-layouts.app :schema="[
    '@context' => 'https://schema.org',
    '@type' => 'Store',
    'name' => 'BODA STORE',
    'description' => Setting::get('seo.default_description_'.$locale),
    'url' => route('home'),
    'currenciesAccepted' => 'EGP',
    'paymentAccepted' => 'Cash on Delivery',
    'areaServed' => ['@type' => 'Country', 'name' => 'Egypt'],
]">

    {{-- ============================================================== HERO --}}
    <section data-hero class="relative overflow-hidden bg-forest-900 text-ivory">
        <div class="relative grid min-h-[min(88vh,52rem)] lg:grid-cols-12">

            {{-- Type column --}}
            <div class="relative z-10 flex flex-col justify-center px-6 py-20 md:px-12 lg:col-span-6 lg:px-16 xl:px-24">
                @if ($hero?->eyebrow)
                    <p data-hero-fade class="eyebrow text-gold opacity-0">{{ $hero->eyebrow }}</p>
                @endif

                <h1 class="mt-5 font-display text-[clamp(2.75rem,6.2vw,5.5rem)] font-light leading-[0.98] tracking-[-0.03em]">
                    @php
                        $words = preg_split('/\s+/u', trim($hero?->title ?? __('home.intro.title')));
                    @endphp
                    @foreach (array_chunk($words, max(1, (int) ceil(count($words) / 3))) as $line)
                        <span data-hero-line class="-mb-[0.14em] block overflow-hidden pb-[0.22em]">
                            <span class="block">{{ implode(' ', $line) }}</span>
                        </span>
                    @endforeach
                </h1>

                @if ($hero?->subtitle)
                    <p data-hero-fade class="mt-7 max-w-md text-[0.9375rem] leading-relaxed text-ivory/70 opacity-0">
                        {{ $hero->subtitle }}
                    </p>
                @endif

                <div data-hero-fade class="mt-10 flex flex-wrap items-center gap-4 opacity-0">
                    <a href="{{ $hero?->link_url ?: route('shop.index') }}" class="btn btn-copper">
                        {{ $hero?->button_label ?: __('common.actions.shop_now') }}
                    </a>
                    <a href="{{ route('pages.show', 'about') }}" class="btn btn-ghost-light">
                        {{ __('home.intro.link') }}
                    </a>
                </div>

                {{-- Workshop credentials, set as a small editorial strip. --}}
                <dl data-hero-fade class="mt-14 flex flex-wrap gap-x-10 gap-y-5 border-t border-ivory/15 pt-7 opacity-0">
                    @foreach ([['stat_one_value', 'stat_one_label'], ['stat_two_value', 'stat_two_label'], ['stat_three_value', 'stat_three_label']] as [$v, $l])
                        <div>
                            <dt class="tnum font-display text-2xl text-gold">{{ \App\Support\HomeContent::get($v) }}</dt>
                            <dd class="mt-1 text-[0.6875rem] uppercase tracking-[0.14em] text-ivory/65 rtl:text-xs rtl:normal-case rtl:tracking-normal">
                                {{ \App\Support\HomeContent::get($l) }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Image column --}}
            <div data-hero-media class="relative min-h-[22rem] lg:col-span-6 lg:min-h-full">
                @if ($hero?->image_path)
                    <picture>
                        @if ($webp = \App\Support\Media::webpUrl($hero->image_path))
                            <source srcset="{{ $webp }}" type="image/webp">
                        @endif
                        <img src="{{ Storage::disk('public')->url($hero->image_path) }}"
                             alt="" width="1920" height="1080"
                             fetchpriority="high" decoding="async"
                             class="absolute inset-0 h-full w-full object-cover">
                    </picture>
                @endif

                {{-- Gradient tying the image back into the type column. --}}
                <div aria-hidden="true"
                     class="absolute inset-0 bg-gradient-to-r from-forest-900 via-forest-900/35 to-transparent
                            lg:from-forest-900 lg:via-forest-900/20 rtl:bg-gradient-to-l"></div>
            </div>
        </div>

        {{-- Scroll cue --}}
        <div data-hero-fade class="absolute bottom-6 start-1/2 -translate-x-1/2 opacity-0 rtl:translate-x-1/2" aria-hidden="true">
            <span class="block h-10 w-px animate-pulse bg-gradient-to-b from-transparent via-gold to-transparent"></span>
        </div>
    </section>

    {{-- ====================================================== BRAND INTRO --}}
    <section class="section relative overflow-hidden">
        <div class="shell grid gap-12 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-5">
                <p class="eyebrow" data-reveal="fade">{{ __('home.intro.eyebrow') }}</p>
                <h2 class="mt-5 font-display text-[clamp(1.875rem,4vw,3.25rem)] leading-[1.08]" data-reveal="up">
                    {{ \App\Support\HomeContent::get('intro_title') }}
                </h2>
            </div>

            <div class="lg:col-span-6 lg:col-start-7">
                <p class="text-[1.0625rem] leading-[1.75] text-charcoal/80" data-reveal="up" data-reveal-delay="0.1">
                    {{ \App\Support\HomeContent::get('intro_text') }}
                </p>

                <a href="{{ route('pages.show', 'about') }}"
                   class="link-underline mt-8 inline-block text-[0.8125rem] font-medium tracking-wide text-copper"
                   data-reveal="fade" data-reveal-delay="0.2">
                    {{ __('home.intro.link') }}
                </a>
            </div>
        </div>
    </section>

    {{-- ========================================================= CATEGORIES --}}
    <section class="section pt-0">
        <div class="shell">
            <x-ui.section-heading
                :eyebrow="__('home.categories.eyebrow')"
                :title="__('home.categories.title')"
                :href="route('shop.index')"
                :link-label="__('common.actions.view_all')" />

            {{--
                Deliberately asymmetric: the first category is a tall feature,
                the rest sit in a staggered column so the grid never reads as a
                row of identical cards.
            --}}
            <div class="mt-12 grid gap-5 md:grid-cols-12 md:gap-6" data-reveal-group data-reveal-stagger="0.09">
                @foreach ($categories as $index => $category)
                    @php
                        $span = match ($index) {
                            0 => 'md:col-span-7 md:row-span-2',
                            1, 2 => 'md:col-span-5',
                            default => 'md:col-span-4',
                        };
                        $aspect = $index === 0 ? 'aspect-[4/5] md:aspect-auto md:h-full' : 'aspect-[16/10]';
                    @endphp

                    <a href="{{ route('categories.show', $category->slug) }}"
                       data-reveal-item
                       class="group/cat relative block overflow-hidden bg-forest-900 {{ $span }}">

                        <div class="{{ $aspect }} w-full">
                            @if ($category->image_path)
                                <img src="{{ Storage::disk('public')->url($category->image_path) }}"
                                     alt="" width="900" height="1100" loading="lazy" decoding="async"
                                     class="h-full w-full object-cover opacity-85 transition-all duration-[1.1s] ease-[var(--ease-editorial)] group-hover/cat:scale-[1.04] group-hover/cat:opacity-100">
                            @endif
                        </div>

                        <div aria-hidden="true"
                             class="absolute inset-0 bg-gradient-to-t from-forest-950/85 via-forest-950/15 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-6 md:p-7">
                            <div>
                                <h3 class="font-display text-ivory {{ $index === 0 ? 'text-[clamp(1.5rem,3vw,2.5rem)]' : 'text-xl md:text-2xl' }}">
                                    {{ $category->name }}
                                </h3>
                                <p class="tnum mt-1.5 text-[0.75rem] text-ivory/65">
                                    {{ __('home.categories.count', ['count' => $category->products_count]) }}
                                </p>
                            </div>

                            <span aria-hidden="true"
                                  class="grid h-10 w-10 shrink-0 place-items-center border border-ivory/35 text-ivory transition-all duration-500 group-hover/cat:border-copper group-hover/cat:bg-copper">
                                <svg class="h-3.5 w-3.5 rtl:rotate-180" viewBox="0 0 14 14" fill="none">
                                    <path d="M1 7h12M8 2l5 5-5 5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =========================================================== FEATURED --}}
    @if ($featured->isNotEmpty())
        <section class="section pt-0">
            <div class="shell">
                <x-ui.section-heading
                    :eyebrow="__('home.featured.eyebrow')"
                    :title="__('home.featured.title')"
                    :text="__('home.featured.text')"
                    :href="route('shop.index', ['sort' => 'featured'])"
                    :link-label="__('common.actions.view_all')" />

                <div class="mt-12 grid grid-cols-2 gap-x-5 gap-y-11 md:grid-cols-4 md:gap-x-6"
                     data-reveal-group data-reveal-stagger="0.07">
                    @foreach ($featured->take(4) as $product)
                        <x-product.card :product="$product" data-reveal-item />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ====================================================== CRAFTSMANSHIP --}}
    <section class="relative overflow-hidden bg-charcoal-900 text-ivory" data-parallax-scope>
        <div class="grid lg:grid-cols-2">
            <div class="relative min-h-[24rem] overflow-hidden lg:min-h-[42rem]">
                @if ($craftImage = $categories->firstWhere('slug', 'copper-brass')?->banner_path)
                    <img data-parallax="10"
                         src="{{ Storage::disk('public')->url($craftImage) }}"
                         alt="" width="1920" height="1080" loading="lazy" decoding="async"
                         class="absolute inset-0 h-[120%] w-full object-cover opacity-70">
                @endif
                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-charcoal-900/60 to-transparent"></div>
            </div>

            <div class="flex flex-col justify-center px-6 py-20 md:px-12 lg:px-16 xl:px-24">
                <p class="eyebrow text-gold" data-reveal="fade">{{ __('home.craft.eyebrow') }}</p>

                <h2 class="mt-5 font-display text-[clamp(1.875rem,4vw,3.25rem)] leading-[1.08] text-ivory" data-reveal="up">
                    {{ \App\Support\HomeContent::get('craft_title') }}
                </h2>

                <p class="mt-7 max-w-lg text-[1.0625rem] leading-[1.75] text-ivory/70" data-reveal="up" data-reveal-delay="0.1">
                    {{ \App\Support\HomeContent::get('craft_text') }}
                </p>

                <a href="{{ route('pages.show', 'about') }}" class="btn btn-ghost-light mt-10 self-start"
                   data-reveal="fade" data-reveal-delay="0.2">
                    {{ __('home.craft.link') }}
                </a>
            </div>
        </div>

        {{-- Materials marquee --}}
        <div data-marquee="34" class="overflow-hidden border-t border-ivory/12 py-5">
            <div data-marquee-track class="flex w-max gap-10 whitespace-nowrap">
                @for ($i = 0; $i < 2; $i++)
                    <span class="flex gap-10 text-[0.75rem] uppercase tracking-[0.3em] text-ivory/35 rtl:tracking-[0.1em] rtl:normal-case rtl:text-sm"
                          @if ($i === 1) aria-hidden="true" @endif>
                        {{ __('home.craft.marquee') }}
                    </span>
                @endfor
            </div>
        </div>
    </section>

    {{-- ======================================================= BEST SELLERS --}}
    @if ($bestSellers->isNotEmpty())
        <section class="section">
            <div class="shell">
                <x-ui.section-heading
                    :eyebrow="__('home.best_sellers.eyebrow')"
                    :title="__('home.best_sellers.title')"
                    :href="route('shop.index', ['sort' => 'popular'])"
                    :link-label="__('common.actions.view_all')" />

                <div class="mt-12 grid grid-cols-2 gap-x-5 gap-y-11 md:grid-cols-4 md:gap-x-6"
                     data-reveal-group data-reveal-stagger="0.07">
                    @foreach ($bestSellers as $product)
                        <x-product.card :product="$product" data-reveal-item />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================ RAMADAN --}}
    @if ($showRamadan && $ramadan->isNotEmpty())
        <section class="relative overflow-hidden bg-forest">
            @if ($promoBanner?->image_url)
                <img src="{{ $promoBanner->image_url }}" alt="" width="1920" height="1080" loading="lazy" decoding="async"
                     class="absolute inset-0 h-full w-full object-cover opacity-35">
            @endif
            <div aria-hidden="true" class="hairlines opacity-40"></div>

            <div class="shell relative grid gap-12 py-20 lg:grid-cols-12 lg:items-center lg:py-28">
                <div class="lg:col-span-4">
                    <p class="eyebrow text-gold" data-reveal="fade">{{ $promoBanner?->eyebrow ?: __('home.ramadan.eyebrow') }}</p>
                    <h2 class="mt-5 font-display text-[clamp(2rem,4.2vw,3.5rem)] leading-[1.06] text-ivory" data-reveal="up">
                        {{ $promoBanner?->title ?: __('home.ramadan.title') }}
                    </h2>
                    <p class="mt-6 text-[0.9375rem] leading-relaxed text-ivory/65" data-reveal="up" data-reveal-delay="0.08">
                        {{ $promoBanner?->subtitle ?: __('home.ramadan.text') }}
                    </p>
                    <a href="{{ $promoBanner?->link_url ?: route('categories.show', 'ramadan-decorations') }}"
                       class="btn btn-copper mt-9" data-reveal="fade" data-reveal-delay="0.16">
                        {{ $promoBanner?->button_label ?: __('home.ramadan.cta') }}
                    </a>
                </div>

                <div class="lg:col-span-7 lg:col-start-6">
                    <div class="grid grid-cols-2 gap-5 md:grid-cols-3" data-reveal-group data-reveal-stagger="0.08">
                        @foreach ($ramadan->take(3) as $index => $product)
                            <a href="{{ route('products.show', $product->slug) }}"
                               data-reveal-item
                               class="group/rp block {{ $index === 1 ? 'md:mt-10' : '' }} {{ $index === 2 ? 'max-md:hidden' : '' }}">
                                <div class="media-frame aspect-[4/5]">
                                    @if ($product->primaryImage)
                                        <img src="{{ Storage::disk('public')->url($product->primaryImage->path) }}"
                                             alt="{{ $product->name }}" width="600" height="750" loading="lazy" decoding="async"
                                             class="h-full w-full object-cover transition-transform duration-[1.1s] ease-[var(--ease-editorial)] group-hover/rp:scale-[1.05]">
                                    @endif
                                </div>
                                <h3 class="mt-3.5 font-display text-[0.9375rem] text-ivory transition-colors group-hover/rp:text-gold">
                                    {{ $product->name }}
                                </h3>
                                <p class="tnum mt-1 text-[0.8125rem] text-ivory/65">{{ Money::format($product->effective_price) }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= NEW ARRIVALS --}}
    @if ($newArrivals->isNotEmpty())
        <section class="section">
            <div class="shell">
                <x-ui.section-heading
                    :eyebrow="__('home.new_arrivals.eyebrow')"
                    :title="__('home.new_arrivals.title')"
                    :href="route('shop.index', ['sort' => 'newest'])"
                    :link-label="__('common.actions.view_all')" />

                <div class="mt-12 grid grid-cols-2 gap-x-5 gap-y-11 md:grid-cols-4 md:gap-x-6"
                     data-reveal-group data-reveal-stagger="0.07">
                    @foreach ($newArrivals as $product)
                        <x-product.card :product="$product" data-reveal-item />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= TESTIMONIALS --}}
    @if ($showTestimonials && $testimonials->isNotEmpty())
        <section class="section bg-ivory-100 py-20 md:py-28">
            <div class="shell">
                <x-ui.section-heading
                    :eyebrow="__('home.testimonials.eyebrow')"
                    :title="__('home.testimonials.title')"
                    align="center"
                    class="!flex-col !items-center text-center" />

                <ul class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-4" data-reveal-group data-reveal-stagger="0.08">
                    @foreach ($testimonials as $testimonial)
                        <li data-reveal-item class="flex flex-col border-t border-charcoal/15 pt-6">
                            <x-ui.stars :rating="$testimonial->rating" style="font-size: 0.875rem" class="mb-4" />

                            <blockquote class="flex-1 text-[0.9375rem] leading-relaxed text-charcoal/80">
                                {{ $testimonial->quote }}
                            </blockquote>

                            <footer class="mt-6">
                                <p class="text-sm font-medium">{{ $testimonial->author_name }}</p>
                                @if ($testimonial->role)
                                    <p class="mt-0.5 text-[0.75rem] text-charcoal/65">{{ $testimonial->role }}</p>
                                @endif
                            </footer>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============================================================ PROMISE --}}
    <section class="section">
        <div class="shell">
            <ul class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group data-reveal-stagger="0.07">
                @foreach (['cod', 'shipping', 'returns', 'made'] as $i => $key)
                    <li data-reveal-item class="border-t border-charcoal/15 pt-6">
                        <span class="tnum font-display text-sm text-copper">0{{ $i + 1 }}</span>
                        <h3 class="mt-3 font-display text-lg">{{ __('home.promise.'.$key.'_title') }}</h3>
                        <p class="mt-2 text-[0.875rem] leading-relaxed text-charcoal/65">{{ __('home.promise.'.$key.'_text') }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</x-layouts.app>
