<?php

namespace App\Filament\Concerns;

use Filament\Forms\Components\FileUpload;

final class FormParts
{
    /**
     * Image upload restricted by real MIME type and size. Filament stores the
     * file under a random name, so the client's filename is never trusted.
     */
    public static function image(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120);
    }

    /** Column holding the name in the interface language. */
    public static function localized(string $base): string
    {
        return $base.'_'.(app()->getLocale() === 'ar' ? 'ar' : 'en');
    }
}
