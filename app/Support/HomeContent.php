<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Homepage copy an administrator can override (Store settings → Homepage).
 * A blank setting falls back to the translation file.
 */
final class HomeContent
{
    /** Setting name => translation key. */
    public const FIELDS = [
        'intro_title' => 'home.intro.title',
        'intro_text' => 'home.intro.text',
        'craft_title' => 'home.craft.title',
        'craft_text' => 'home.craft.text',
        'stat_one_value' => 'home.craft.stat_one_value',
        'stat_one_label' => 'home.craft.stat_one_label',
        'stat_two_value' => 'home.craft.stat_two_value',
        'stat_two_label' => 'home.craft.stat_two_label',
        'stat_three_value' => 'home.craft.stat_three_value',
        'stat_three_label' => 'home.craft.stat_three_label',
    ];

    public static function get(string $field): string
    {
        $value = Setting::get('home.'.$field.'_'.app()->getLocale());

        return filled($value) ? $value : __(self::FIELDS[$field]);
    }
}
