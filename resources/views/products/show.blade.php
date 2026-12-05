<x-layouts.app :title="$product->meta_title ?: $product->name"
               :description="$product->meta_description ?: $product->short_description"
               :image="$product->primaryImage ? Storage::disk('public')->url($product->primaryImage->path) : null"
               :schema="$schema">

    <div class="pt-8 md:pt-12">
        <livewire:product.detail :product="$product" />
    </div>

    <livewire:product.reviews :product="$product" />

    @if ($related->isNotEmpty())
        <section class="section border-t border-charcoal/10 pt-16">
            <div class="shell">
                <x-ui.section-heading
                    :eyebrow="__('shop.product.related_subtitle')"
                    :title="__('shop.product.related')" />

                <div class="mt-10 grid grid-cols-2 gap-x-5 gap-y-11 md:grid-cols-4 md:gap-x-6"
                     data-reveal-group data-reveal-stagger="0.07">
                    @foreach ($related as $item)
                        <x-product.card :product="$item" data-reveal-item />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
