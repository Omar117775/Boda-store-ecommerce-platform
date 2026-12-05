<div>
    @if ($product)
        <div wire:key="quick-view-{{ $product->id }}"
             x-data="{
                 open: false,
                 close() { this.open = false; window.boda?.setScrollLock(false); setTimeout(() => $wire.close(), 250); },
             }"
             x-init="$nextTick(() => { open = true; window.boda?.setScrollLock(true); $refs.close.focus() })"
             @keydown.escape.window="close()"
             @cart-updated.window="close()"
             class="fixed inset-0 z-[65] flex items-end justify-center md:items-center md:p-8">

            <div x-show="open" x-transition.opacity.duration.300ms @click="close()"
                 class="absolute inset-0 bg-charcoal/55 backdrop-blur-[2px]"></div>

            <div x-show="open"
                 x-transition:enter="transition ease-[var(--ease-editorial)] duration-500"
                 x-transition:enter-start="opacity-0 translate-y-8"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 translate-y-4"
                 data-lenis-prevent
                 class="relative max-h-[90vh] w-full max-w-4xl overflow-y-auto overscroll-contain bg-ivory pt-14 shadow-2xl"
                 role="dialog" aria-modal="true" aria-label="{{ $product->name }}" x-trap="open">

                <button type="button" x-ref="close" @click="close()"
                        class="absolute end-3 top-3 z-10 grid h-10 w-10 place-items-center transition-colors hover:text-copper"
                        aria-label="{{ __('common.actions.close') }}">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="m2 2 12 12M14 2 2 14" stroke="currentColor" stroke-width="1.3"/>
                    </svg>
                </button>

                <livewire:product.detail :product="$product" :compact="true" :key="'qv-detail-'.$product->id" />
            </div>
        </div>
    @endif
</div>
