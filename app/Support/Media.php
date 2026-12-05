<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Uploaded images get a resized WebP sibling. Views only emit a WebP <source>
 * when that file really exists, so a missing sibling can never break an image.
 */
final class Media
{
    private const MAX_WIDTH = 2000;

    public static function webpPath(string $path): ?string
    {
        return preg_match('/\.(jpe?g|png)$/i', $path)
            ? preg_replace('/\.(jpe?g|png)$/i', '.webp', $path)
            : null;
    }

    public static function webpUrl(?string $path): ?string
    {
        $webp = $path ? self::webpPath($path) : null;
        $disk = Storage::disk('public');

        return $webp && $disk->exists($webp) ? $disk->url($webp) : null;
    }

    public static function optimise(?string $path): void
    {
        $webp = $path ? self::webpPath($path) : null;
        $disk = Storage::disk('public');

        if (! $webp || $disk->exists($webp) || ! $disk->exists($path) || ! function_exists('imagewebp')) {
            return;
        }

        $file = $disk->path($path);
        $size = @getimagesize($file);

        // Refuse absurd dimensions before GD tries to allocate for them.
        if (! $size || $size[0] * $size[1] > 40_000_000) {
            return;
        }

        $image = @imagecreatefromstring((string) file_get_contents($file));

        if (! $image) {
            return;
        }

        if (imagesx($image) > self::MAX_WIDTH) {
            $image = imagescale($image, self::MAX_WIDTH) ?: $image;
        }

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);
        imagewebp($image, $disk->path($webp), 82);
    }
}
