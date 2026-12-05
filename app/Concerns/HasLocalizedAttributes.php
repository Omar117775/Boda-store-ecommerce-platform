<?php

namespace App\Concerns;

/**
 * Resolves "virtual" localized attributes backed by `<name>_en` / `<name>_ar` columns.
 *
 * A model declares:  protected array $localizable = ['name', 'description'];
 * Then `$product->name` returns the column matching the active locale, falling back
 * to the application fallback locale when the translation is empty.
 */
trait HasLocalizedAttributes
{
    public function getAttribute($key)
    {
        if (! array_key_exists($key, $this->attributes)
            && ! $this->hasAttributeMutator($key)
            && ! $this->isRelation($key)
            && in_array($key, $this->localizable ?? [], true)) {
            return $this->localized($key);
        }

        return parent::getAttribute($key);
    }

    public function localized(string $attribute, ?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $value = $this->attributes[$attribute.'_'.$locale] ?? null;

        if (filled($value)) {
            return $value;
        }

        $fallback = config('app.fallback_locale', 'en');

        return $this->attributes[$attribute.'_'.$fallback] ?? $this->attributes[$attribute.'_en'] ?? null;
    }

    /** Column name for the active locale, useful for ORDER BY / WHERE clauses. */
    public static function localizedColumn(string $attribute, ?string $locale = null): string
    {
        return $attribute.'_'.($locale ?: app()->getLocale());
    }
}
