<x-layouts.app :title="$page->meta_title ?: $page->title" :description="$page->meta_description">
    <article class="shell max-w-3xl py-16 md:py-24">
        <header>
            <p class="eyebrow" data-reveal="fade">{{ __('common.brand') }}</p>
            <h1 class="mt-4 font-display text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.05]" data-reveal="up">
                {{ $page->title }}
            </h1>
            <div class="mt-8 h-px w-16 bg-copper" data-reveal="fade"></div>
        </header>

        <div class="prose-boda mt-10" data-reveal="up" data-reveal-delay="0.08">
            {!! str($page->content)->sanitizeHtml() !!}
        </div>

        <footer class="mt-16 border-t border-charcoal/10 pt-8">
            <p class="text-[0.75rem] text-charcoal/65">
                {{ __('common.footer.rights') }} — {{ $page->updated_at->isoFormat('LL') }}
            </p>
        </footer>
    </article>
</x-layouts.app>
