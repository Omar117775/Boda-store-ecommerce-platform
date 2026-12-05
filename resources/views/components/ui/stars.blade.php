@props(['rating' => 0, 'max' => 5])

@php
    $rating = (float) $rating;
    $percent = $max > 0 ? max(0, min(100, ($rating / $max) * 100)) : 0;
    $id = 'stars-'.Str::random(6);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex']) }}
      role="img"
      aria-label="{{ number_format($rating, 1) }} / {{ $max }}">
    {{-- Sized from the font size: one em per star. --}}
    <svg viewBox="0 0 {{ $max * 20 }} 20" fill="none" aria-hidden="true"
         style="width: {{ $max }}em; height: 1em; flex: none;">
        <defs>
            <linearGradient id="{{ $id }}" x1="0" x2="1" y1="0" y2="0">
                <stop offset="{{ $percent }}%" stop-color="#B8734D"/>
                <stop offset="{{ $percent }}%" stop-color="transparent" stop-opacity="0"/>
            </linearGradient>
        </defs>

        @for ($i = 0; $i < $max; $i++)
            <path transform="translate({{ $i * 20 }} 0)"
                  d="M10 2.4l2.3 4.9 5.2.7-3.8 3.7.9 5.3-4.6-2.5-4.6 2.5.9-5.3L2.5 8l5.2-.7L10 2.4Z"
                  fill="url(#{{ $id }})"
                  stroke="#B8734D" stroke-width="1" stroke-linejoin="round" opacity="0.9"/>
        @endfor
    </svg>
</span>
