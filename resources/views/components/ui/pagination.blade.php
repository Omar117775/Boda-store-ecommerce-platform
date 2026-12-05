@php
    // Livewire paginators move with wire:click; plain ones with links.
    $live = isset($this) && method_exists($this, 'gotoPage');
@endphp

@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 text-sm" aria-label="{{ __('common.labels.page') }}">
        @foreach (['previous' => $paginator->previousPageUrl(), 'next' => $paginator->nextPageUrl()] as $direction => $url)
            @if ($direction === 'next')
                <p class="tnum text-[0.8125rem] text-charcoal/65">
                    {{ __('common.labels.page') }} {{ $paginator->currentPage() }} {{ __('common.labels.of') }} {{ $paginator->lastPage() }}
                </p>
            @endif

            @if (! $url)
                <span class="border border-charcoal/10 px-5 py-2.5 text-charcoal/30">{{ __('pagination.'.$direction) }}</span>
            @elseif ($live)
                <button type="button" wire:click="{{ $direction }}Page('{{ $paginator->getPageName() }}')" x-on:click="($el.closest('[data-results]') ?? $el.closest('section'))?.scrollIntoView({ behavior: 'smooth' })"
                        class="border border-charcoal/25 px-5 py-2.5 transition-colors hover:border-forest hover:bg-forest hover:text-ivory">
                    {{ __('pagination.'.$direction) }}
                </button>
            @else
                <a href="{{ $url }}" rel="{{ $direction === 'next' ? 'next' : 'prev' }}"
                   class="border border-charcoal/25 px-5 py-2.5 transition-colors hover:border-forest hover:bg-forest hover:text-ivory">
                    {{ __('pagination.'.$direction) }}
                </a>
            @endif
        @endforeach
    </nav>
@endif
