@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'canonical' => null,
    'bodyClass' => '',
    'headerTheme' => 'light',   // light (ivory page) | over (transparent over dark hero)
    'schema' => null,
])

@php
    use App\Http\Middleware\SetLocale;
    use App\Models\Setting;

    $locale = app()->getLocale();
    $dir = SetLocale::direction($locale);
    $suffix = Setting::get('store.name_'.$locale, 'BODA STORE');
    $pageTitle = match (true) {
        ! $title => Setting::get('seo.default_title_'.$locale, $suffix),
        str_contains($title, $suffix) || str_contains($title, 'BODA STORE') => $title,
        default => $title.' — '.$suffix,
    };
    $metaDescription = $description ?: Setting::get('seo.default_description_'.$locale);
    $canonicalUrl = $canonical ?: url()->current();
@endphp

<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    {{-- Each locale is a separate URL state; tell crawlers about the other one. --}}
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <link rel="alternate" hreflang="en" href="{{ url()->current() }}?lang=en">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $suffix }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="{{ $locale === 'ar' ? 'ar_EG' : 'en_US' }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $image }}">
    @endif
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">

    <meta name="theme-color" content="#183B35">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">

    @if ($schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-ivory text-charcoal antialiased {{ $bodyClass }}">

    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:start-4 focus:z-[100] focus:bg-forest focus:px-5 focus:py-3 focus:text-ivory focus:text-sm">
        {{ __('common.nav.home') }}
    </a>

    <x-site.announcement-bar />

    <x-site.header :theme="$headerTheme" />

    <main id="main" class="relative">
        {{ $slot }}
    </main>

    <x-site.footer />

    <livewire:cart.drawer />
    <livewire:product.quick-view />
    <x-site.toasts />

    @stack('scripts')
    @livewireScripts
</body>
</html>
