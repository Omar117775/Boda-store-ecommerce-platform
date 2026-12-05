<x-layouts.app :title="__('checkout.title')">
    <header class="shell pb-10 pt-14 md:pt-20">
        <h1 class="font-display text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.05]">{{ __('checkout.title') }}</h1>
        <p class="mt-4 text-[0.9375rem] text-charcoal/65">{{ __('checkout.subtitle') }}</p>
    </header>

    <livewire:checkout.form />
</x-layouts.app>
