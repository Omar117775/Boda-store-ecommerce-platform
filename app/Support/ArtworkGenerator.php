<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Generates the brand art direction used for demo catalogue imagery.
 *
 * These are abstract material studies — a lit ground in the BODA STORE palette
 * with fine geometric line work drawn over it — rather than attempts to depict
 * a product. They are placeholders for real photography; the admin image
 * uploader writes to the same disk and paths, so swapping them in is a drop-in.
 *
 * Technique: the lit ground is computed per pixel on a small canvas and
 * bicubically upscaled (smooth, no alpha banding), then the line work and grain
 * are drawn at full resolution so edges stay crisp.
 */
class ArtworkGenerator
{
    public const IVORY = [0xF4, 0xEF, 0xE6];

    public const FOREST = [0x18, 0x3B, 0x35];

    public const COPPER = [0xB8, 0x73, 0x4D];

    public const GOLD = [0xC5, 0xA6, 0x6A];

    public const CHARCOAL = [0x29, 0x27, 0x22];

    private int $seed = 0;

    public function __construct(private readonly string $disk = 'public') {}

    /**
     * @param  string  $motif  curtains|lanterns|copper|ramadan|accessories|story
     * @return string storage-relative path
     */
    public function make(string $path, string $motif, string $seedKey, int $width = 1200, int $height = 1500): string
    {
        $this->seed = crc32($seedKey) & 0x7FFFFFFF;

        // Line work is drawn at 2x and resampled down. GD's own imageantialias()
        // discards the alpha channel on lines, so supersampling is the only way
        // to get smooth edges AND translucency at the same time.
        $scale = 2;
        $bw = $width * $scale;
        $bh = $height * $scale;

        $big = $this->ground($motif, $bw, $bh);

        match ($motif) {
            'curtains' => $this->curtainLines($big, $bw, $bh),
            'lanterns' => $this->starLattice($big, $bw, $bh),
            'copper' => $this->concentricRings($big, $bw, $bh),
            'ramadan' => $this->rosetteField($big, $bw, $bh),
            'accessories' => $this->interlace($big, $bw, $bh),
            default => $this->archColonnade($big, $bw, $bh),
        };

        $image = imagecreatetruecolor($width, $height);
        imagecopyresampled($image, $big, 0, 0, 0, 0, $width, $height, $bw, $bh);
        imagedestroy($big);

        imagealphablending($image, true);
        imagesavealpha($image, false);

        $this->grain($image, $width, $height);

        $full = $this->absolutePath($path);
        @mkdir(dirname($full), 0775, true);
        imagejpeg($image, $full, 88);

        if (function_exists('imagewebp')) {
            imagewebp($image, preg_replace('/\.jpe?g$/', '.webp', $full), 84);
        }

        imagedestroy($image);

        return $path;
    }

    // ------------------------------------------------------------------ ground

    /**
     * Per-pixel lit ground: a two-stop vertical gradient, an off-centre key
     * light with smooth quadratic falloff, and a corner vignette. Rendered at
     * 1/8 scale and resampled up, which removes every trace of banding.
     */
    private function ground(string $motif, int $width, int $height): \GdImage
    {
        [$top, $bottom, $light, $lightStrength] = $this->paletteFor($motif);

        $w = 180;
        $h = (int) max(60, round($w * $height / $width));

        $small = imagecreatetruecolor($w, $h);

        // Key light position, stable for a given seed.
        $lx = $this->randBetween(0.28, 0.72);
        $ly = $this->randBetween(0.18, 0.42);
        $lr = $this->randBetween(0.55, 0.85);

        for ($y = 0; $y < $h; $y++) {
            $v = $y / max(1, $h - 1);

            // Ease the vertical ramp so the midtones sit where the eye expects them.
            $ev = $v * $v * (3 - 2 * $v);

            for ($x = 0; $x < $w; $x++) {
                $u = $x / max(1, $w - 1);

                $r = $top[0] + ($bottom[0] - $top[0]) * $ev;
                $g = $top[1] + ($bottom[1] - $top[1]) * $ev;
                $b = $top[2] + ($bottom[2] - $top[2]) * $ev;

                // Radial key light (aspect-corrected so it stays round).
                $dx = ($u - $lx);
                $dy = ($v - $ly) * ($height / $width);
                $d = sqrt($dx * $dx + $dy * $dy) / $lr;
                $fall = max(0.0, 1.0 - $d);
                $fall = $fall * $fall * $lightStrength;

                $r += ($light[0] - $r) * $fall;
                $g += ($light[1] - $g) * $fall;
                $b += ($light[2] - $b) * $fall;

                // Gentle corner vignette.
                $cx = $u - 0.5;
                $cy = $v - 0.5;
                $vig = 1.0 - min(1.0, (($cx * $cx + $cy * $cy) / 0.5)) * 0.22;

                imagesetpixel($small, $x, $y, imagecolorallocate(
                    $small,
                    (int) max(0, min(255, $r * $vig)),
                    (int) max(0, min(255, $g * $vig)),
                    (int) max(0, min(255, $b * $vig)),
                ));
            }
        }

        $image = imagecreatetruecolor($width, $height);
        imagecopyresampled($image, $small, 0, 0, 0, 0, $width, $height, $w, $h);
        imagedestroy($small);

        imagealphablending($image, true);
        imagesavealpha($image, false);

        return $image;
    }

    /** @return array{0: int[], 1: int[], 2: int[], 3: float} top, bottom, light, strength */
    private function paletteFor(string $motif): array
    {
        return match ($motif) {
            'curtains' => [[0xFA, 0xF6, 0xEE], [0xC9, 0xBA, 0xA2], [0xFF, 0xFD, 0xF8], 0.55],
            'lanterns' => [[0x14, 0x31, 0x2C], [0x0A, 0x1C, 0x19], [0xE6, 0xBE, 0x7E], 0.72],
            'copper' => [[0x4A, 0x2C, 0x1D], [0x1E, 0x15, 0x10], [0xE0, 0x9A, 0x60], 0.78],
            'ramadan' => [[0x1B, 0x41, 0x3A], [0x08, 0x1A, 0x18], [0xD8, 0xB0, 0x72], 0.62],
            'accessories' => [[0xEF, 0xE8, 0xDB], [0xBD, 0xAB, 0x91], [0xFF, 0xFA, 0xF0], 0.5],
            default => [[0x22, 0x4A, 0x42], [0x0B, 0x1B, 0x18], [0xE2, 0xB0, 0x74], 0.74],
        };
    }

    // --------------------------------------------------------------- line work

    /** Soft vertical tonal folds — fabric read as light and shade, not as shapes. */
    private function curtainLines(\GdImage $image, int $w, int $h): void
    {
        $folds = 9;
        $spacing = $w / $folds;

        for ($i = -1; $i <= $folds; $i++) {
            $x = ($i + $this->randBetween(-0.16, 0.16)) * $spacing;
            $sway = $this->randBetween(-30, 30);
            $width = (int) ($spacing * $this->randBetween(0.34, 0.52));

            // Shadow in the trough of the fold: a wide, very soft band whose
            // density peaks in the middle and fades out on both sides.
            for ($o = 0; $o < $width; $o++) {
                $t = $o / max(1, $width - 1);
                $falloff = sin($t * M_PI);                  // 0 -> 1 -> 0
                $alpha = (int) (127 - $falloff * 18);
                $color = $this->rgba($image, 0x5E, 0x4E, 0x3B, $alpha);
                $this->curve($image, $x + $o, $sway, $h, $color);
            }

            // Specular where the fold turns back towards the light.
            for ($o = 1; $o <= 14; $o++) {
                $falloff = 1 - ($o / 14);
                $alpha = (int) (127 - $falloff * 16);
                $color = $this->rgba($image, 0xFF, 0xFD, 0xF7, $alpha);
                $this->curve($image, $x - $o, $sway, $h, $color);
            }
        }
    }

    private function curve(\GdImage $image, float $x, float $sway, int $h, int $color): void
    {
        $segments = 90;
        $prevX = $x;
        $prevY = 0;

        for ($s = 1; $s <= $segments; $s++) {
            $t = $s / $segments;
            $nx = $x + sin($t * M_PI) * $sway;
            $ny = (int) ($t * $h);
            imageline($image, (int) $prevX, (int) $prevY, (int) $nx, $ny, $color);
            $prevX = $nx;
            $prevY = $ny;
        }
    }

    /** Pierced-brass starlight: a dense lattice of fine stars fading from the light. */
    private function starLattice(\GdImage $image, int $w, int $h): void
    {
        $cols = 7;
        $rows = (int) round($cols * $h / $w);
        $cellW = $w / $cols;
        $cellH = $h / $rows;

        for ($r = -1; $r <= $rows; $r++) {
            for ($c = -1; $c <= $cols; $c++) {
                $x = ($c + 0.5) * $cellW + (($r % 2) ? $cellW / 2 : 0);
                $y = ($r + 0.5) * $cellH;

                // Nearer the top-centre light, the piercings read brighter.
                $d = sqrt(pow(($x / $w) - 0.5, 2) + pow(($y / $h) - 0.3, 2));
                $alpha = (int) max(46, min(104, 46 + $d * 96));

                $gold = $this->rgba($image, 0xE4, 0xBD, 0x7C, $alpha);
                $this->star($image, $x, $y, $cellW * 0.3, $gold);
                $this->star($image, $x, $y, $cellW * 0.16, $gold);
            }
        }

        // Fine connecting lattice.
        $line = $this->rgba($image, 0xC5, 0xA6, 0x6A, 108);

        for ($r = 0; $r <= $rows; $r++) {
            imageline($image, 0, (int) ($r * $cellH), $w, (int) ($r * $cellH), $line);
        }
    }

    private function star(\GdImage $image, float $cx, float $cy, float $r, int $color): void
    {
        $points = [];

        for ($i = 0; $i < 16; $i++) {
            $radius = $i % 2 === 0 ? $r : $r * 0.41;
            $angle = ($i / 16) * 2 * M_PI - M_PI / 2;
            $points[] = (int) round($cx + cos($angle) * $radius);
            $points[] = (int) round($cy + sin($angle) * $radius);
        }

        imagepolygon($image, $points, $color);
    }

    /** Lathe rings with hammer speckle — a copper surface seen very close. */
    private function concentricRings(\GdImage $image, int $w, int $h): void
    {
        $cx = $w * $this->randBetween(0.42, 0.58);
        $cy = $h * $this->randBetween(0.4, 0.56);
        $max = max($w, $h) * 0.78;

        for ($r = 14.0; $r < $max; $r *= 1.055) {
            $alpha = (int) (92 + ($r / $max) * 28);
            $color = $this->rgba($image, 0xF0, 0xB4, 0x78, $alpha);
            imageellipse($image, (int) $cx, (int) $cy, (int) ($r * 2), (int) ($r * 1.98), $color);

            $shadow = $this->rgba($image, 0x2A, 0x16, 0x0C, $alpha + 6);
            imageellipse($image, (int) $cx, (int) $cy, (int) ($r * 2) + 3, (int) ($r * 1.98) + 3, $shadow);
        }

        // Hammer dimples catching the key light.
        for ($i = 0; $i < 900; $i++) {
            $angle = $this->rand() * 2 * M_PI;
            $dist = sqrt($this->rand()) * $max;
            $x = (int) ($cx + cos($angle) * $dist);
            $y = (int) ($cy + sin($angle) * $dist * 0.99);

            if ($x < -20 || $y < -20 || $x > $w + 20 || $y > $h + 20) {
                continue;
            }

            $size = (int) $this->randBetween(6, 20);
            $light = $this->rgba($image, 0xFF, 0xD2, 0x9A, (int) $this->randBetween(104, 122));
            imagefilledellipse($image, $x, $y, $size, (int) ($size * 0.82), $light);

            $dark = $this->rgba($image, 0x24, 0x12, 0x08, (int) $this->randBetween(110, 124));
            imagefilledellipse($image, $x + 2, $y + 3, $size, (int) ($size * 0.82), $dark);
        }
    }

    /** Eight-point rosette tessellation — the geometry Ramadan decoration is built on. */
    private function rosetteField(\GdImage $image, int $w, int $h): void
    {
        $size = $w / 4.5;

        for ($row = -1; $row * $size * 0.86 < $h + $size; $row++) {
            for ($col = -1; $col * $size < $w + $size; $col++) {
                $x = $col * $size + (($row % 2) ? $size / 2 : 0);
                $y = $row * $size * 0.86;

                $d = sqrt(pow(($x / $w) - 0.5, 2) + pow(($y / $h) - 0.3, 2));
                $alpha = (int) max(62, min(110, 62 + $d * 86));
                $gold = $this->rgba($image, 0xD4, 0xAE, 0x72, $alpha);

                $this->rosette($image, $x, $y, $size * 0.46, $gold);
                $this->rosette($image, $x, $y, $size * 0.24, $gold);
            }
        }

        // A few brighter stars scattered for depth.
        for ($i = 0; $i < 18; $i++) {
            $glow = $this->rgba($image, 0xF2, 0xD6, 0x9C, (int) $this->randBetween(70, 100));
            $this->star($image, $this->rand() * $w, $this->rand() * $h, $this->randBetween(8, 26), $glow);
        }
    }

    /** Mamluk strapwork: two rotated square grids reading as woven interlace. */
    private function interlace(\GdImage $image, int $w, int $h): void
    {
        $step = $w / 7;
        $ink = $this->rgba($image, 0x18, 0x3B, 0x35, 104);
        $copper = $this->rgba($image, 0xB8, 0x73, 0x4D, 100);

        for ($i = -14; $i < 28; $i++) {
            $offset = $i * $step;
            imageline($image, (int) $offset, 0, (int) ($offset + $h), $h, $ink);
            imageline($image, (int) $offset, 0, (int) ($offset - $h), $h, $ink);
            imageline($image, (int) ($offset + $step * 0.5), 0, (int) ($offset + $step * 0.5 + $h), $h, $copper);
            imageline($image, (int) ($offset + $step * 0.5), 0, (int) ($offset + $step * 0.5 - $h), $h, $copper);
        }

        // Rosette nodes where the straps cross.
        for ($row = 0; $row * $step < $h + $step; $row++) {
            for ($col = -1; $col * $step < $w + $step; $col++) {
                $this->rosette($image, $col * $step, $row * $step, $step * 0.22, $copper);
            }
        }
    }

    /** A lamplit colonnade: glowing doorways framed in fine brass line. */
    private function archColonnade(\GdImage $image, int $w, int $h): void
    {
        $arches = 5;
        $span = $w / $arches;
        $spring = (int) ($h * 0.46);
        $r = (int) ($span * 0.36);

        for ($i = 0; $i < $arches; $i++) {
            $cx = (int) (($i + 0.5) * $span);

            // Warm light inside the doorway, layered so it deepens to the centre.
            for ($k = 0; $k < 12; $k++) {
                $inset = (int) ($k * $r / 14);
                $glow = $this->rgba($image, 0xE8, 0xB4, 0x72, $i === 2 ? 118 : 121);
                imagefilledarc($image, $cx, $spring, ($r - $inset) * 2, (int) (($r - $inset) * 2.2), 180, 360, $glow, IMG_ARC_PIE);
                imagefilledrectangle($image, $cx - $r + $inset, $spring, $cx + $r - $inset, $h, $glow);
            }

            // Brass frame, drawn twice for depth.
            foreach ([[0, 40], [(int) ($span * 0.07), 84]] as [$offset, $alpha]) {
                $rr = $r + $offset;
                $line = $this->rgba($image, 0xC5, 0xA6, 0x6A, $alpha);

                for ($t = 0; $t < 4; $t++) {
                    imagearc($image, $cx, $spring, ($rr - $t) * 2, (int) (($rr - $t) * 2.2), 180, 360, $line);
                    imageline($image, $cx - $rr + $t, $spring, $cx - $rr + $t, $h, $line);
                    imageline($image, $cx + $rr - $t, $spring, $cx + $rr - $t, $h, $line);
                }
            }

            $this->star($image, $cx, $spring - $r * 1.45, $span * 0.07, $this->rgba($image, 0xE4, 0xBD, 0x7C, 50));
        }
    }

    private function rosette(\GdImage $image, float $cx, float $cy, float $r, int $color): void
    {
        for ($k = 0; $k < 2; $k++) {
            $points = [];
            $offset = $k * (M_PI / 4);

            for ($i = 0; $i < 4; $i++) {
                $angle = ($i / 4) * 2 * M_PI + $offset;
                $points[] = (int) round($cx + cos($angle) * $r);
                $points[] = (int) round($cy + sin($angle) * $r);
            }

            imagepolygon($image, $points, $color);
        }
    }

    /** Fine film grain so flat fills read as photographed material. */
    private function grain(\GdImage $image, int $w, int $h): void
    {
        $light = $this->rgba($image, 255, 252, 245, 108);
        $dark = $this->rgba($image, 0, 0, 0, 112);
        $count = (int) (($w * $h) / 22);

        for ($i = 0; $i < $count; $i++) {
            imagesetpixel(
                $image,
                (int) ($this->rand() * $w),
                (int) ($this->rand() * $h),
                $this->rand() > 0.5 ? $light : $dark,
            );
        }
    }

    // ------------------------------------------------------------------ random

    /** Deterministic pseudo-random float in [0,1) so a re-run reproduces the catalogue. */
    private function rand(): float
    {
        $this->seed = ($this->seed * 1103515245 + 12345) & 0x7FFFFFFF;

        return $this->seed / 0x7FFFFFFF;
    }

    private function randBetween(float $min, float $max): float
    {
        return $min + $this->rand() * ($max - $min);
    }

    /** imagecolorallocatealpha with the alpha clamped to GD's 0-127 range. */
    private function rgba(\GdImage $image, int $r, int $g, int $b, int $alpha): int
    {
        return imagecolorallocatealpha($image, $r, $g, $b, max(0, min(127, $alpha)));
    }

    private function absolutePath(string $path): string
    {
        return Storage::disk($this->disk)->path($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }
}
