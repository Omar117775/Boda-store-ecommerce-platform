<section id="reviews" class="section border-t border-charcoal/10 pt-16">
    <div class="shell grid gap-12 lg:grid-cols-12 lg:gap-16">

        {{-- Summary --}}
        <div class="lg:col-span-4">
            <p class="eyebrow">{{ __('shop.product.reviews') }}</p>

            <div class="mt-5 flex items-baseline gap-4">
                <span class="tnum font-display text-5xl">{{ number_format((float) $product->rating_avg, 1) }}</span>
                <div>
                    <x-ui.stars :rating="$product->rating_avg" style="font-size: 1rem" />
                    <p class="tnum mt-1 text-[0.8125rem] text-charcoal/65">
                        {{ $product->reviews_count === 1
                            ? __('shop.product.rating_count_one')
                            : __('shop.product.rating_count', ['count' => $product->reviews_count]) }}
                    </p>
                </div>
            </div>

            {{-- Rating breakdown --}}
            @if ($product->reviews_count > 0)
                <ul class="mt-7 space-y-2">
                    @for ($star = 5; $star >= 1; $star--)
                        @php
                            $count = (int) ($breakdown[$star] ?? 0);
                            $percent = $product->reviews_count > 0 ? round(($count / $product->reviews_count) * 100) : 0;
                        @endphp
                        <li class="flex items-center gap-3 text-[0.75rem]">
                            <span class="tnum w-3 text-charcoal/65">{{ $star }}</span>
                            <span class="h-1.5 flex-1 bg-charcoal/10">
                                <span class="block h-full bg-copper transition-[width] duration-700" style="width: {{ $percent }}%"></span>
                            </span>
                            <span class="tnum w-8 text-end text-charcoal/65">{{ $count }}</span>
                        </li>
                    @endfor
                </ul>
            @endif

            @if ($submitted)
                <p role="status" class="mt-7 border border-forest/25 bg-forest/5 p-4 text-[0.8125rem] leading-relaxed text-forest">
                    {{ __('shop.product.review_submitted') }}
                </p>
            @else
                <button type="button" wire:click="$toggle('formOpen')" class="btn btn-outline mt-7 w-full">
                    {{ __('shop.product.write_review') }}
                </button>
            @endif
        </div>

        {{-- Form + list --}}
        <div class="lg:col-span-7 lg:col-start-6">

            @if ($formOpen)
                <form wire:submit="submit" class="mb-12 border border-charcoal/12 bg-ivory-50 p-6">
                    <h3 class="font-display text-lg">{{ __('shop.product.write_review') }}</h3>

                    @guest
                        <p class="mt-2 text-[0.75rem] text-charcoal/65">{{ __('shop.product.review_login_hint') }}</p>
                    @endguest

                    <div class="mt-6 grid gap-6">
                        {{-- Rating --}}
                        <div>
                            <p class="field-label">{{ __('shop.product.your_rating') }}</p>
                            <div class="flex gap-1.5" role="radiogroup" aria-label="{{ __('shop.product.your_rating') }}">
                                @for ($star = 1; $star <= 5; $star++)
                                    <button type="button" wire:click="$set('rating', {{ $star }})"
                                            role="radio" aria-checked="{{ $rating === $star ? 'true' : 'false' }}"
                                            aria-label="{{ $star }}"
                                            class="transition-transform duration-200 hover:scale-110">
                                        <svg class="h-7 w-7" viewBox="0 0 20 20" fill="none">
                                            <path d="M10 2.4l2.3 4.9 5.2.7-3.8 3.7.9 5.3-4.6-2.5-4.6 2.5.9-5.3L2.5 8l5.2-.7L10 2.4Z"
                                                  fill="{{ $star <= $rating ? '#B8734D' : 'transparent' }}"
                                                  stroke="{{ $star <= $rating ? '#B8734D' : 'rgba(41,39,34,0.3)' }}"
                                                  stroke-width="1.1" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                @endfor
                            </div>
                            @error('rating') <p id="product-reviews-rating-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="rv-name" class="field-label">{{ __('shop.reviews_form.name') }}</label>
                            <input id="rv-name" type="text" wire:model.blur="authorName"
                                   class="field @error('authorName') field-error @enderror" @error('authorName') aria-invalid="true" aria-describedby="product-reviews-authorName-error" @enderror>
                            @error('authorName') <p id="product-reviews-authorName-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="rv-title" class="field-label">
                                {{ __('shop.product.review_title') }}
                                <span class="normal-case tracking-normal text-charcoal/65">({{ __('common.labels.optional') }})</span>
                            </label>
                            <input id="rv-title" type="text" wire:model.blur="title" class="field">
                        </div>

                        <div>
                            <label for="rv-body" class="field-label">{{ __('shop.product.review_body') }}</label>
                            <textarea id="rv-body" wire:model.blur="body" rows="4"
                                      class="field resize-none @error('body') field-error @enderror" @error('body') aria-invalid="true" aria-describedby="product-reviews-body-error" @enderror></textarea>
                            @error('body') <p id="product-reviews-body-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="submit">
                                {{ __('shop.reviews_form.submit') }}
                            </button>
                            <button type="button" wire:click="$set('formOpen', false)" class="btn btn-outline">
                                {{ __('common.actions.cancel') }}
                            </button>
                        </div>
                    </div>
                </form>
            @endif

            @if ($reviews->isEmpty())
                <p class="py-12 text-center text-sm text-charcoal/65">{{ __('shop.product.no_reviews') }}</p>
            @else
                <ul class="divide-y divide-charcoal/10">
                    @foreach ($reviews as $review)
                        <li wire:key="review-{{ $review->id }}" class="py-7 first:pt-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <x-ui.stars :rating="$review->rating" style="font-size: 0.8125rem" />
                                @if ($review->is_verified_purchase)
                                    <span class="badge badge-soft">{{ __('shop.product.verified_purchase') }}</span>
                                @endif
                                <time class="tnum ms-auto text-[0.75rem] text-charcoal/65"
                                      datetime="{{ $review->created_at->toDateString() }}">
                                    {{ $review->created_at->isoFormat('LL') }}
                                </time>
                            </div>

                            @if ($review->title)
                                <h4 class="mt-3 font-display text-base">{{ $review->title }}</h4>
                            @endif

                            <p class="mt-2 text-[0.9375rem] leading-relaxed text-charcoal/75">{{ $review->body }}</p>
                            <p class="mt-3 text-[0.8125rem] text-charcoal/65">{{ $review->author_name }}</p>
                        </li>
                    @endforeach
                </ul>

                @if ($reviews->hasPages())
                    <div class="mt-8 border-t border-charcoal/10 pt-6">{{ $reviews->links('components.ui.pagination') }}</div>
                @endif
            @endif
        </div>
    </div>
</section>
