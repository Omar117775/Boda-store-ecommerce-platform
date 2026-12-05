<x-layouts.app :title="__('orders.tracking.title')">
    <div class="shell max-w-xl py-16 md:py-28">

        <p class="eyebrow" data-reveal="fade">{{ __('common.footer.support') }}</p>
        <h1 class="mt-4 font-display text-[clamp(2rem,4.5vw,3.25rem)] leading-[1.06]" data-reveal="up">
            {{ __('orders.tracking.lookup_title') }}
        </h1>
        <p class="mt-4 text-[0.9375rem] leading-relaxed text-charcoal/65" data-reveal="up" data-reveal-delay="0.08">
            {{ __('orders.tracking.lookup_text') }}
        </p>

        <form method="POST" action="{{ route('orders.track.lookup') }}" class="mt-10 space-y-6" data-reveal="up" data-reveal-delay="0.14">
            @csrf

            <div>
                <label for="order_number" class="field-label">{{ __('orders.tracking.order_number') }}</label>
                <input id="order_number" name="order_number" type="text"
                       value="{{ old('order_number') }}" required autofocus
                       placeholder="BD-000000-XXXXXX" dir="ltr"
                       class="field tnum uppercase @error('order_number') field-error @enderror" @error('order_number') aria-invalid="true" aria-describedby="orders-track-order_number-error" @enderror>
                @error('order_number') <p id="orders-track-order_number-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="field-label">{{ __('orders.tracking.phone') }}</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required
                       placeholder="01012345678" dir="ltr" autocomplete="tel"
                       class="field tnum @error('phone') field-error @enderror" @error('phone') aria-invalid="true" aria-describedby="orders-track-phone-error" @enderror>
                @error('phone') <p id="orders-track-phone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary w-full">{{ __('orders.tracking.submit') }}</button>
        </form>

        <p class="mt-8 border-t border-charcoal/12 pt-6 text-sm text-charcoal/65">
            {{ __('account.auth.have_account') }}
            <a href="{{ route('login') }}" class="link-underline text-copper">{{ __('account.auth.login') }}</a>
        </p>
    </div>
</x-layouts.app>
