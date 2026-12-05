<button type="button"
        data-cart-trigger
        @click="$dispatch('open-cart')"
        class="relative grid h-10 w-10 place-items-center transition-colors hover:text-copper"
        aria-label="{{ __('common.nav.cart') }}">

    <svg class="h-[18px] w-[18px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <path d="M3.5 5.75h13l-1.1 10.1a1.5 1.5 0 0 1-1.5 1.4H6.1a1.5 1.5 0 0 1-1.5-1.4L3.5 5.75Z"
              stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>
        <path d="M7.25 8V5.5a2.75 2.75 0 0 1 5.5 0V8" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
    </svg>

    @if ($count > 0)
        <span wire:key="count-{{ $count }}"
              class="tnum absolute -top-0.5 -end-0.5 grid h-[17px] min-w-[17px] place-items-center rounded-full bg-copper px-1 text-[0.5625rem] font-semibold text-ivory">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</button>
