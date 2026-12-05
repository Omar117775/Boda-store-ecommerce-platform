<x-layouts.app :title="$category->meta_title ?: $category->name"
               :description="$category->meta_description ?: $category->description"
               :image="$category->banner_path ? Storage::disk('public')->url($category->banner_path) : null">

    {{-- Category banner --}}
    <header class="relative overflow-hidden bg-forest-900 text-ivory" data-parallax-scope>
        @if ($category->banner_path)
            <img data-parallax="8"
                 src="{{ Storage::disk('public')->url($category->banner_path) }}"
                 alt="" width="1920" height="900" fetchpriority="high" decoding="async"
                 class="absolute inset-0 h-[115%] w-full object-cover opacity-60">
        @endif

        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-forest-950/90 via-forest-950/45 to-forest-950/25"></div>

        <div class="shell relative flex min-h-[20rem] flex-col justify-end py-14 md:min-h-[26rem] md:py-20">
            <nav aria-label="Breadcrumb">
                <ol class="flex flex-wrap items-center gap-1.5 text-[0.75rem] text-ivory/65">
                    <li><a href="{{ route('home') }}" class="tap-target transition-colors hover:text-gold">{{ __('shop.product.breadcrumb_home') }}</a></li>
                    <li aria-hidden="true" class="rtl:rotate-180">/</li>
                    <li><a href="{{ route('shop.index') }}" class="tap-target transition-colors hover:text-gold">{{ __('shop.title') }}</a></li>
                    @if ($category->parent)
                        <li aria-hidden="true" class="rtl:rotate-180">/</li>
                        <li><a href="{{ route('categories.show', $category->parent->slug) }}" class="transition-colors hover:text-gold">{{ $category->parent->name }}</a></li>
                    @endif
                </ol>
            </nav>

            <h1 class="mt-5 font-display text-[clamp(2.25rem,5.5vw,4.5rem)] leading-[1.02]">{{ $category->name }}</h1>

            @if ($category->description)
                <p class="mt-5 max-w-2xl text-[0.9375rem] leading-relaxed text-ivory/70">{{ $category->description }}</p>
            @endif

            @if ($category->children->isNotEmpty())
                <ul class="mt-8 flex flex-wrap gap-2.5">
                    @foreach ($category->children as $child)
                        <li>
                            <a href="{{ route('categories.show', $child->slug) }}"
                               class="inline-block border border-ivory/30 px-4 py-2 text-[0.8125rem] transition-colors hover:border-gold hover:bg-gold hover:text-forest-900">
                                {{ $child->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </header>

    <div class="pt-12">
        <livewire:shop.product-grid :initial="$initial" :locked-category="$category->slug" />
    </div>
</x-layouts.app>
