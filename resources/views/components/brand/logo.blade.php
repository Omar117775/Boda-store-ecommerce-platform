@props([
    'variant' => 'full',   // full | stacked | mark
    'size' => 'md',        // sm | md | lg
])

{{--
    BODA STORE wordmark.

    Set in Fraunces at a tight optical tracking rather than drawn as paths, so
    it stays crisp at every size and inherits the current colour — which is how
    it works on both the ivory header and the forest footer. "STORE" is set
    smaller and widely tracked so the two words read as one lockup, separated by
    a copper hairline drawn from the brand palette.
--}}

@php
    $scale = match ($size) {
        'sm' => ['wordmark' => 'text-base', 'sub' => 'text-[0.5rem]', 'gap' => 'gap-1.5', 'rule' => 'h-3'],
        'lg' => ['wordmark' => 'text-3xl md:text-4xl', 'sub' => 'text-[0.6875rem]', 'gap' => 'gap-3', 'rule' => 'h-6'],
        default => ['wordmark' => 'text-xl md:text-2xl', 'sub' => 'text-[0.5625rem]', 'gap' => 'gap-2.5', 'rule' => 'h-4'],
    };
@endphp

@if ($variant === 'mark')
    {{-- Khatim (eight-point star) monogram, used for the favicon and app icon. --}}
    <svg viewBox="0 0 64 64" fill="none" role="img" aria-label="{{ __('common.brand') }}"
         {{ $attributes->merge(['class' => 'block']) }}>
        <rect x="12" y="12" width="40" height="40" stroke="currentColor" stroke-width="1.6" opacity="0.55"/>
        <rect x="12" y="12" width="40" height="40" stroke="currentColor" stroke-width="1.6" opacity="0.55"
              transform="rotate(45 32 32)"/>
        <text x="32" y="32" text-anchor="middle" dominant-baseline="central"
              font-family="Fraunces, Georgia, serif" font-size="26" font-weight="500"
              letter-spacing="-0.5" fill="currentColor">B</text>
    </svg>
@elseif ($variant === 'stacked')
    <span dir="ltr" {{ $attributes->merge(['class' => 'inline-flex flex-col items-center leading-none']) }}>
        <span class="font-display {{ $scale['wordmark'] }} tracking-[0.12em] leading-none"
              style="font-family: 'Fraunces', Georgia, serif;">BODA</span>
        <span class="mt-1.5 flex items-center gap-2">
            <span class="h-px w-4 bg-copper"></span>
            <span class="{{ $scale['sub'] }} font-medium uppercase tracking-[0.38em] opacity-80"
                  style="font-family: 'IBM Plex Sans', sans-serif;">Store</span>
            <span class="h-px w-4 bg-copper"></span>
        </span>
    </span>
@else
    <span dir="ltr" {{ $attributes->merge(['class' => 'inline-flex items-baseline '.$scale['gap'].' leading-none']) }}>
        <span class="font-display {{ $scale['wordmark'] }} tracking-[0.1em] leading-none"
              style="font-family: 'Fraunces', Georgia, serif;">BODA</span>
        <span aria-hidden="true" class="{{ $scale['rule'] }} w-px self-center bg-copper opacity-70"></span>
        <span class="{{ $scale['sub'] }} font-medium uppercase tracking-[0.34em] opacity-80"
              style="font-family: 'IBM Plex Sans', sans-serif;">Store</span>
    </span>
@endif
