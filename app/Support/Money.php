<?php

namespace App\Support;

/**
 * Egyptian Pound formatting.
 *
 * Western digits are used in both locales: Arabic-Indic numerals are rare in
 * Egyptian online retail and read as unfamiliar next to a price.
 */
final class Money
{
    public static function format(float|int|string|null $amount, bool $withCurrency = true): string
    {
        $amount = (float) ($amount ?? 0);
        $decimals = fmod($amount, 1.0) === 0.0 ? 0 : 2;
        $formatted = number_format($amount, $decimals, '.', ',');

        if (! $withCurrency) {
            return $formatted;
        }

        return app()->getLocale() === 'ar'
            ? $formatted.' '.__('common.currency')
            : __('common.currency').' '.$formatted;
    }

    /**
     * A deduction. The left-to-right mark keeps the minus in front of the
     * number when the surrounding text is Arabic.
     */
    public static function discount(float|int|string|null $amount): string
    {
        $mark = app()->getLocale() === 'ar' ? "\u{200E}" : '';

        return $mark.'−'.self::format($amount);
    }

    /** Compact form for badges, e.g. "1.2k". */
    public static function compact(float|int|null $amount): string
    {
        $amount = (float) ($amount ?? 0);

        return $amount >= 1000
            ? rtrim(rtrim(number_format($amount / 1000, 1, '.', ''), '0'), '.').'k'
            : number_format($amount, 0);
    }
}
