<x-layouts.app :title="__('shop.title')" :description="__('shop.subtitle')">

    <header class="shell pb-10 pt-14 md:pt-20">
        <p class="eyebrow" data-reveal="fade">{{ __('common.nav.shop') }}</p>
        <h1 class="mt-4 font-display text-[clamp(2.25rem,5vw,4rem)] leading-[1.05]" data-reveal="up">
            {{ __('shop.all_products') }}
        </h1>
        <p class="mt-5 max-w-xl text-[0.9375rem] leading-relaxed text-charcoal/65" data-reveal="up" data-reveal-delay="0.08">
            {{ __('shop.subtitle') }}
        </p>
    </header>

    <livewire:shop.product-grid :initial="$initial" />
</x-layouts.app>
