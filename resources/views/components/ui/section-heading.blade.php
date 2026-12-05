@props([
    'eyebrow' => null,
    'title' => null,
    'text' => null,
    'align' => 'start',       // start | center
    'href' => null,
    'linkLabel' => null,
    'tone' => 'dark',         // dark | light
])

@php
    $alignClasses = $align === 'center' ? 'text-center items-center' : 'items-start';
    $titleTone = $tone === 'light' ? 'text-ivory' : '';
    $textTone = $tone === 'light' ? 'text-ivory/65' : 'text-charcoal/65';
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 md:flex-row md:items-end md:justify-between']) }}>
    <div class="flex max-w-2xl flex-col {{ $alignClasses }}">
        @if ($eyebrow)
            <p class="eyebrow {{ $tone === 'light' ? 'text-gold' : '' }}" data-reveal="fade">{{ $eyebrow }}</p>
        @endif

        @if ($title)
            <h2 class="mt-3 font-display text-[clamp(1.75rem,3.6vw,3rem)] leading-[1.1] {{ $titleTone }}"
                data-reveal="up">{{ $title }}</h2>
        @endif

        @if ($text)
            <p class="mt-4 max-w-xl text-[0.9375rem] leading-relaxed {{ $textTone }}" data-reveal="up" data-reveal-delay="0.08">
                {{ $text }}
            </p>
        @endif
    </div>

    @if ($href && $linkLabel)
        <a href="{{ $href }}" data-reveal="fade"
           class="link-underline shrink-0 text-[0.8125rem] font-medium tracking-wide {{ $tone === 'light' ? 'text-ivory' : '' }}">
            {{ $linkLabel }}
            <span aria-hidden="true" class="ms-1 inline-block transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180">→</span>
        </a>
    @endif
</div>
