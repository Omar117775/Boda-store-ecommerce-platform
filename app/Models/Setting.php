<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value store for everything an administrator can change without a deploy:
 * store details, social links, shipping notices, SEO defaults, homepage toggles.
 *
 * The lookup map is cached as a plain array (never as models or collections) so
 * the cached payload stays serialisation-safe across deploys.
 */
class Setting extends Model
{
    public const CACHE_KEY = 'boda.settings.map';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::memo()->forget(self::CACHE_KEY);
    }

    /**
     * Flat "group.key" => cast value map.
     *
     * @return array<string, mixed>
     */
    public static function map(): array
    {
        return Cache::memo()->rememberForever(self::CACHE_KEY, function (): array {
            $map = [];

            foreach (static::query()->get() as $setting) {
                $map[$setting->group.'.'.$setting->key] = $setting->castValue();
            }

            return $map;
        });
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        $value = static::map()[$path] ?? null;

        // A field left blank in the admin falls back; false and 0 are real values.
        return $value === null || $value === '' ? $default : $value;
    }

    public static function set(string $path, mixed $value, string $type = 'string'): void
    {
        [$group, $key] = array_pad(explode('.', $path, 2), 2, null);

        if ($key === null) {
            [$group, $key] = ['general', $group];
        }

        static::updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
                'type' => $type,
            ],
        );
    }

    public function castValue(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'number' => is_numeric($this->value) ? $this->value + 0 : 0,
            'json', 'array' => json_decode((string) $this->value, true) ?? [],
            default => $this->value,
        };
    }
}
