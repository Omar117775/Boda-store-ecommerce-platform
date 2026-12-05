@use('App\Models\Setting')

@php $locale = app()->getLocale(); @endphp

<x-layouts.app :title="__('pages.contact.title')" :description="__('pages.contact.subtitle')">
    <div class="shell grid gap-12 py-16 md:py-24 lg:grid-cols-12 lg:gap-16">

        <header class="lg:col-span-4">
            <p class="eyebrow" data-reveal="fade">{{ __('common.nav.contact') }}</p>
            <h1 class="mt-4 font-display text-[clamp(2rem,4.2vw,3.25rem)] leading-[1.06]" data-reveal="up">
                {{ __('pages.contact.title') }}
            </h1>
            <p class="mt-5 text-[0.9375rem] leading-relaxed text-charcoal/65" data-reveal="up" data-reveal-delay="0.08">
                {{ __('pages.contact.subtitle') }}
            </p>

            <dl class="mt-10 space-y-7" data-reveal="up" data-reveal-delay="0.16">
                <div>
                    <dt class="eyebrow">{{ __('pages.contact.studio') }}</dt>
                    <dd class="mt-2 text-[0.9375rem] leading-relaxed text-charcoal/80">
                        {{ Setting::get('store.address_'.$locale) }}
                    </dd>
                </div>

                @if ($phone = Setting::get('store.phone'))
                    <div>
                        <dt class="eyebrow">{{ __('pages.contact.call_us') }}</dt>
                        <dd class="mt-2">
                            <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr" class="tnum link-underline text-[0.9375rem]">{{ $phone }}</a>
                        </dd>
                    </div>
                @endif

                @if ($email = Setting::get('store.email'))
                    <div>
                        <dt class="eyebrow">{{ __('pages.contact.email_us') }}</dt>
                        <dd class="mt-2">
                            <a href="mailto:{{ $email }}" class="link-underline text-[0.9375rem]">{{ $email }}</a>
                        </dd>
                    </div>
                @endif

                @if ($whatsapp = Setting::get('store.whatsapp'))
                    <div>
                        <dt class="eyebrow">{{ __('pages.contact.whatsapp') }}</dt>
                        <dd class="mt-2">
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}"
                               target="_blank" rel="noopener noreferrer"
                               dir="ltr" class="tnum link-underline text-[0.9375rem]">{{ $whatsapp }}</a>
                        </dd>
                    </div>
                @endif

                <div>
                    <dt class="eyebrow">{{ __('pages.contact.hours') }}</dt>
                    <dd class="mt-2 text-[0.9375rem] text-charcoal/80">{{ Setting::get('store.working_hours_'.$locale) }}</dd>
                </div>
            </dl>
        </header>

        <div class="lg:col-span-7 lg:col-start-6">
            <div class="border border-charcoal/12 bg-ivory-50 p-7 md:p-9" data-reveal="up">
                <h2 class="font-display text-xl">{{ __('pages.contact.form_title') }}</h2>
                <div class="mt-7">
                    <livewire:contact.form />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
