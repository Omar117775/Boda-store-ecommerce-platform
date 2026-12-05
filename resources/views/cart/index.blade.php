<x-layouts.app :title="__('cart.title')">
    <header class="shell pb-8 pt-14 md:pt-20">
        <h1 class="font-display text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.05]">{{ __('cart.title') }}</h1>
    </header>

    <livewire:cart.page />
</x-layouts.app>
