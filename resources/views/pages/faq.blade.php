<x-layouts.app :title="__('pages.faq.title')" :description="__('pages.faq.subtitle')">
    <div class="shell grid gap-12 py-16 md:py-24 lg:grid-cols-12 lg:gap-16">

        <header class="lg:col-span-4 lg:sticky lg:top-[calc(var(--header-height)+2rem)] lg:self-start">
            <p class="eyebrow" data-reveal="fade">{{ __('common.footer.support') }}</p>
            <h1 class="mt-4 font-display text-[clamp(2rem,4.2vw,3.25rem)] leading-[1.06]" data-reveal="up">
                {{ __('pages.faq.title') }}
            </h1>
            <p class="mt-5 text-[0.9375rem] leading-relaxed text-charcoal/65" data-reveal="up" data-reveal-delay="0.08">
                {{ __('pages.faq.subtitle') }}
            </p>

            <div class="mt-9 border-t border-charcoal/12 pt-6" data-reveal="fade" data-reveal-delay="0.16">
                <p class="text-sm font-medium">{{ __('pages.faq.still_stuck') }}</p>
                <a href="{{ route('contact') }}" class="link-underline mt-2 inline-block text-sm text-copper">
                    {{ __('pages.faq.contact_us') }}
                </a>
            </div>
        </header>

        <div class="lg:col-span-7 lg:col-start-6">
            @forelse ($groups as $category => $faqs)
                <section class="mb-12 last:mb-0">
                    <h2 class="eyebrow">{{ __('pages.faq.category.'.$category) }}</h2>

                    <div class="mt-5 divide-y divide-charcoal/10 border-y border-charcoal/10" x-data="{ open: null }">
                        @foreach ($faqs as $faq)
                            <div>
                                <h3>
                                    <button type="button"
                                            @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}"
                                            class="flex w-full items-start justify-between gap-6 py-5 text-start"
                                            :aria-expanded="open === {{ $faq->id }}">
                                        <span class="text-[0.9375rem] font-medium">{{ $faq->question }}</span>
                                        <span aria-hidden="true"
                                              class="mt-1 grid h-5 w-5 shrink-0 place-items-center transition-transform duration-300"
                                              :class="open === {{ $faq->id }} && 'rotate-45'">
                                            <svg class="h-3 w-3" viewBox="0 0 12 12" fill="none">
                                                <path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="1.2"/>
                                            </svg>
                                        </span>
                                    </button>
                                </h3>

                                <div x-show="open === {{ $faq->id }}" x-collapse x-cloak>
                                    <p class="pb-6 pe-10 text-[0.9375rem] leading-relaxed text-charcoal/72">{{ $faq->answer }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="text-sm text-charcoal/65">{{ __('common.labels.no_results') }}</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
