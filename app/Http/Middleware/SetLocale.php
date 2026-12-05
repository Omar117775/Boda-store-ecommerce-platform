<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active locale, in priority order:
 *   1. the session (set by the language switcher)
 *   2. the signed-in customer's saved preference
 *   3. the application default (Arabic)
 */
class SetLocale
{
    public const SESSION_KEY = 'boda_locale';

    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        App::setLocale($locale);
        session([self::SESSION_KEY => $locale]);

        // Dates and number words follow the interface language.
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        // ?lang= gives each language its own crawlable URL.
        if ($this->isSupported($request->query('lang'))) {
            return $request->query('lang');
        }

        $session = session(self::SESSION_KEY);

        if ($this->isSupported($session)) {
            return $session;
        }

        if (Auth::check() && $this->isSupported(Auth::user()->locale)) {
            return Auth::user()->locale;
        }

        // Deliberately not Accept-Language: the store opens in Arabic until the
        // visitor chooses otherwise, whatever language their phone is set to.
        return config('app.locale', 'ar');
    }

    private function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::SUPPORTED, true);
    }

    public static function isRtl(?string $locale = null): bool
    {
        return ($locale ?: App::getLocale()) === 'ar';
    }

    public static function direction(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }
}
