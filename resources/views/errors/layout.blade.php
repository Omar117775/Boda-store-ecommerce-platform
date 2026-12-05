@php
    $locale = in_array(app()->getLocale(), ['ar', 'en'], true) ? app()->getLocale() : 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — BODA STORE</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #183B35; color: #F4EFE6;
               font-family: Georgia, 'Segoe UI', Tahoma, serif; text-align: center; padding: 24px; box-sizing: border-box; }
        .brand { letter-spacing: 6px; font-size: 14px; color: #C5A66A; }
        .code { font-size: clamp(64px, 18vw, 140px); line-height: 1; margin: 24px 0 8px; font-weight: 300; }
        h1 { font-weight: 400; font-size: 26px; margin: 0 0 12px; }
        p { max-width: 34rem; margin: 0 auto 32px; opacity: .72; line-height: 1.7; }
        a { display: inline-block; padding: 14px 28px; background: #B8734D; color: #F4EFE6; text-decoration: none; }
        a:focus-visible, a:hover { background: #F4EFE6; color: #183B35; }
    </style>
</head>
<body>
    <main>
        <div class="brand" dir="ltr">BODA STORE</div>
        <div class="code">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a href="/">{{ __('common.errors.back_home') }}</a>
    </main>
</body>
</html>
