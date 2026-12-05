@props(['title' => null, 'heading' => null, 'subheading' => null])

{{--
    Split auth layout: a dark brand panel on one side, the form on the other.
    Deliberately distinct from the storefront chrome so signing in feels like a
    separate, focused task rather than another shop page.
--}}

<x-layouts.app :title="$title">
    <div class="grid min-h-[calc(100vh-var(--header-height)-2.25rem)] lg:grid-cols-2">

        {{-- Brand panel --}}
        <aside class="relative hidden overflow-hidden bg-forest-900 lg:block">
            <div aria-hidden="true" class="hairlines opacity-25"></div>

            <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
                <x-brand.logo variant="stacked" size="lg" class="items-start text-ivory" />

                <div>
                    <p class="eyebrow text-gold">{{ __('home.craft.eyebrow') }}</p>
                    <p class="mt-5 max-w-sm font-display text-[clamp(1.5rem,2.4vw,2.25rem)] leading-[1.15] text-ivory">
                        {{ \App\Support\HomeContent::get('craft_title') }}
                    </p>
                    <p class="mt-5 max-w-sm text-[0.9375rem] leading-relaxed text-ivory/65">
                        {{ \App\Support\HomeContent::get('intro_text') }}
                    </p>
                </div>

                <dl class="flex gap-10 border-t border-ivory/15 pt-7">
                    @foreach ([['stat_one_value', 'stat_one_label'], ['stat_three_value', 'stat_three_label']] as [$v, $l])
                        <div>
                            <dt class="tnum font-display text-xl text-gold">{{ \App\Support\HomeContent::get($v) }}</dt>
                            <dd class="mt-1 text-[0.6875rem] uppercase tracking-[0.14em] text-ivory/65 rtl:text-xs rtl:normal-case rtl:tracking-normal">
                                {{ \App\Support\HomeContent::get($l) }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </aside>

        {{-- Form panel --}}
        <div class="flex items-center justify-center px-6 py-16 md:px-12">
            <div class="w-full max-w-md">
                @if ($heading)
                    <h1 class="font-display text-[clamp(1.875rem,3.6vw,2.75rem)] leading-[1.08]">{{ $heading }}</h1>
                @endif

                @if ($subheading)
                    <p class="mt-3 text-[0.9375rem] text-charcoal/65">{{ $subheading }}</p>
                @endif

                @if (session('status'))
                    <p role="status" class="mt-6 border border-forest/25 bg-forest/5 px-4 py-3 text-sm text-forest">
                        {{ session('status') }}
                    </p>
                @endif

                <div class="mt-9">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
