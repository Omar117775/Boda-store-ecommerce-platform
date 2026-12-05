@php
    use App\Models\Category;
    use App\Models\Setting;

    $locale = app()->getLocale();

    $categories = Category::active()->roots()->orderBy('sort_order')->get();

    $social = collect([
        'instagram' => Setting::get('social.instagram'),
        'facebook' => Setting::get('social.facebook'),
        'tiktok' => Setting::get('social.tiktok'),
        'pinterest' => Setting::get('social.pinterest'),
    ])->filter();
@endphp

<footer class="relative mt-px overflow-hidden bg-forest text-ivory">
    {{-- Decorative hairline grid, very low contrast so it reads as paper texture. --}}
    <div aria-hidden="true"
         class="pointer-events-none absolute inset-0 opacity-[0.07]"
         style="background-image: repeating-linear-gradient(to right, #F4EFE6 0 1px, transparent 1px 12.5%);"></div>

    {{-- Newsletter --}}
    @if (Setting::get('homepage.newsletter_enabled', true))
        <div class="relative border-b border-ivory/12">
            <div class="shell grid gap-10 py-16 md:grid-cols-12 md:items-end md:py-20">
                <div class="md:col-span-5">
                    <p class="eyebrow text-gold">{{ __('common.footer.newsletter_title') }}</p>
                    <h2 class="mt-4 font-display text-[clamp(1.75rem,3.4vw,2.75rem)] leading-[1.12] text-ivory">
                        {{ __('common.footer.newsletter_text') }}
                    </h2>
                </div>

                <div class="md:col-span-6 md:col-start-7">
                    <livewire:newsletter.form />
                </div>
            </div>
        </div>
    @endif

    {{-- Link columns --}}
    <div class="relative shell grid gap-12 py-16 md:grid-cols-12 md:py-20">
        <div class="md:col-span-4">
            <x-brand.logo variant="stacked" size="lg" class="items-start text-ivory" />

            <p class="mt-7 max-w-xs text-sm leading-relaxed text-ivory/65">
                {{ Setting::get('store.tagline_'.$locale) }}
            </p>

            <address class="mt-7 space-y-2 text-sm not-italic text-ivory/65">
                <p>{{ Setting::get('store.address_'.$locale) }}</p>
                @if ($phone = Setting::get('store.phone'))
                    <p><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr" class="tnum link-underline">{{ $phone }}</a></p>
                @endif
                @if ($email = Setting::get('store.email'))
                    <p><a href="mailto:{{ $email }}" class="link-underline">{{ $email }}</a></p>
                @endif
            </address>
        </div>

        <nav class="md:col-span-2" aria-label="{{ __('common.footer.shop') }}">
            <h3 class="eyebrow text-gold">{{ __('common.footer.shop') }}</h3>
            <ul class="mt-5 space-y-3 text-sm text-ivory/70">
                @foreach ($categories as $category)
                    <li><a href="{{ route('categories.show', $category->slug) }}" class="link-underline transition-colors hover:text-ivory">{{ $category->name }}</a></li>
                @endforeach
                <li><a href="{{ route('shop.index') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.nav.all_products') }}</a></li>
            </ul>
        </nav>

        <nav class="md:col-span-2" aria-label="{{ __('common.footer.company') }}">
            <h3 class="eyebrow text-gold">{{ __('common.footer.company') }}</h3>
            <ul class="mt-5 space-y-3 text-sm text-ivory/70">
                <li><a href="{{ route('pages.show', 'about') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.nav.about') }}</a></li>
                <li><a href="{{ route('contact') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.nav.contact') }}</a></li>
                <li><a href="{{ route('faq') }}" class="link-underline transition-colors hover:text-ivory">{{ __('pages.faq.title') }}</a></li>
            </ul>
        </nav>

        <nav class="md:col-span-2" aria-label="{{ __('common.footer.support') }}">
            <h3 class="eyebrow text-gold">{{ __('common.footer.support') }}</h3>
            <ul class="mt-5 space-y-3 text-sm text-ivory/70">
                <li><a href="{{ route('orders.track') }}" class="link-underline transition-colors hover:text-ivory">{{ __('orders.tracking.title') }}</a></li>
                <li><a href="{{ route('pages.show', 'shipping-policy') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.footer.shipping_policy') }}</a></li>
                <li><a href="{{ route('pages.show', 'returns-policy') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.footer.returns_policy') }}</a></li>
                <li><a href="{{ route('account.index') }}" class="link-underline transition-colors hover:text-ivory">{{ __('common.nav.account') }}</a></li>
            </ul>
        </nav>

        <div class="md:col-span-2">
            <h3 class="eyebrow text-gold">{{ __('common.footer.follow') }}</h3>
            <ul class="mt-5 space-y-3 text-sm text-ivory/70">
                @foreach ($social as $network => $url)
                    <li>
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                           class="link-underline capitalize transition-colors hover:text-ivory">{{ $network }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Legal strip --}}
    <div class="relative border-t border-ivory/12">
        <div class="shell flex flex-col gap-4 py-7 text-[0.75rem] text-ivory/65 md:flex-row md:items-center md:justify-between">
            <p class="tnum">
                &copy; {{ now()->year }} {{ Setting::get('store.name_'.$locale, 'BODA STORE') }}. {{ __('common.footer.rights') }}
            </p>

            <ul class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <li><a href="{{ route('pages.show', 'privacy-policy') }}" class="link-underline hover:text-ivory">{{ __('checkout.summary.privacy') }}</a></li>
                <li><a href="{{ route('pages.show', 'terms') }}" class="link-underline hover:text-ivory">{{ __('checkout.summary.terms') }}</a></li>
                <li><a href="{{ route('pages.show', 'returns-policy') }}" class="link-underline hover:text-ivory">{{ __('common.footer.returns_policy') }}</a></li>
            </ul>

            <p class="flex items-center gap-2">
                <span class="inline-block h-1 w-1 rounded-full bg-copper"></span>
                {{ __('common.footer.made_in') }}
            </p>
        </div>
    </div>
</footer>
