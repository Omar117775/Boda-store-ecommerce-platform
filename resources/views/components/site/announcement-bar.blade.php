@php
    use App\Models\Setting;

    $notice = Setting::get('shipping.notice_'.app()->getLocale());
    $phone = Setting::get('store.phone');
@endphp

@if ($notice)
    <div class="relative z-50 bg-forest text-ivory">
        <div class="shell flex h-9 items-center justify-between gap-4 text-[0.6875rem] tracking-wide">
            <p class="truncate">{{ $notice }}</p>

            <div class="hidden items-center gap-5 md:flex">
                <a href="{{ route('orders.track') }}" class="link-underline opacity-80 transition hover:opacity-100">
                    {{ __('orders.tracking.title') }}
                </a>
                @if ($phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr" class="tnum opacity-80 transition hover:opacity-100">
                        {{ $phone }}
                    </a>
                @endif
            </div>
        </div>
    </div>
@endif
