<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Egyptian mobile numbers: 11 digits beginning 010, 011, 012 or 015.
 * Accepts the +20 / 0020 international forms and strips separators, so a
 * customer pasting "+20 100 123 4567" is not rejected for formatting.
 */
class EgyptianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('validation.custom.phone.egyptian_phone')->translate();

            return;
        }

        if (self::normalise((string) $value) === null) {
            $fail('validation.custom.phone.egyptian_phone')->translate();
        }
    }

    /** Returns the canonical 01XXXXXXXXX form, or null when the number is invalid. */
    public static function normalise(string $value): ?string
    {
        // Convert Arabic-Indic digits, then drop every non-digit.
        $value = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^01[0125][0-9]{8}$/', $digits) === 1 ? $digits : null;
    }
}
