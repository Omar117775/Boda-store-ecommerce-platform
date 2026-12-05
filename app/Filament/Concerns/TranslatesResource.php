<?php

namespace App\Filament\Concerns;

/** Pulls a resource's names and navigation group from lang/{locale}/admin.php. */
trait TranslatesResource
{
    public static function getModelLabel(): string
    {
        return __('admin.models.'.static::$langKey.'.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.models.'.static::$langKey.'.many');
    }

    public static function getTitleCaseModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return static::getPluralModelLabel();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.groups.'.static::$groupKey);
    }
}
