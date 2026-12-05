@props(['title' => null, 'heading' => null])

@php
    $user = auth()->user();

    $links = [
        ['route' => 'account.index', 'label' => __('account.nav.overview')],
        ['route' => 'account.orders', 'label' => __('account.nav.orders')],
        ['route' => 'account.addresses', 'label' => __('account.nav.addresses')],
        ['route' => 'account.profile', 'label' => __('account.nav.profile')],
    ];
@endphp

<x-layouts.app :title="$title ?? __('account.title')">
    <div class="shell grid gap-10 py-12 md:py-16 lg:grid-cols-[15rem_1fr] lg:gap-16">

        {{-- Sidebar --}}
        <aside class="min-w-0 lg:sticky lg:top-[calc(var(--header-height)+2rem)] lg:self-start">
            <p class="eyebrow">{{ __('account.title') }}</p>
            <p class="mt-3 font-display text-xl">{{ __('account.greeting', ['name' => $user->first_name]) }}</p>
            <p class="mt-1 truncate text-[0.8125rem] text-charcoal/65 rtl:text-right" dir="ltr">{{ $user->email }}</p>

            <nav class="mt-5 border-y border-charcoal/12 lg:mt-8 lg:border-b-0" aria-label="{{ __('account.title') }}">
                <ul class="no-scrollbar flex gap-6 overflow-x-auto whitespace-nowrap lg:block lg:gap-0 lg:divide-y lg:divide-charcoal/8 lg:whitespace-normal"
                    x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' })">
                    @foreach ($links as $link)
                        @php $active = request()->routeIs($link['route']) || ($link['route'] === 'account.orders' && request()->routeIs('account.orders.*')); @endphp
                        <li>
                            <a href="{{ route($link['route']) }}"
                               @class([
                                   'flex items-center justify-between gap-2 py-3.5 text-sm transition-colors',
                                   'font-medium text-copper' => $active,
                                   'text-charcoal/70 hover:text-charcoal' => ! $active,
                               ])
                               @if ($active) aria-current="page" @endif>
                                {{ $link['label'] }}
                                @if ($active)
                                    <span aria-hidden="true" class="hidden h-px w-4 bg-copper lg:block"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach

                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full py-3.5 text-start text-sm text-charcoal/70 transition-colors hover:text-copper">
                                {{ __('account.nav.logout') }}
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>
        </aside>

        {{-- Content --}}
        <div class="min-w-0">
            @if ($heading)
                <h1 class="font-display text-[clamp(1.75rem,3.4vw,2.5rem)] leading-tight">{{ $heading }}</h1>
                <div class="mt-6 mb-8 h-px w-full bg-charcoal/12"></div>
            @endif

            @if (session('status'))
                <p role="status" class="mb-6 border border-forest/25 bg-forest/5 px-4 py-3 text-sm text-forest">
                    {{ session('status') }}
                </p>
            @endif

            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
