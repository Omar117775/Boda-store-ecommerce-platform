<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Models\ProductImage;
use App\Support\ArtworkGenerator;
use Illuminate\Console\Command;

class GenerateArtworkCommand extends Command
{
    protected $signature = 'boda:artwork {--force : Regenerate files that already exist}';

    protected $description = 'Regenerate the placeholder catalogue artwork for every product, category and banner';

    /** Category slug (or ancestor slug) => motif. */
    private const MOTIFS = [
        'curtains' => 'curtains',
        'blackout-curtains' => 'curtains',
        'sheer-curtains' => 'curtains',
        'jacquard-curtains' => 'curtains',
        'ramadan-decorations' => 'ramadan',
        'ramadan-textiles' => 'ramadan',
        'ramadan-hanging' => 'ramadan',
        'lanterns' => 'lanterns',
        'table-lanterns' => 'lanterns',
        'floor-lanterns' => 'lanterns',
        'hanging-lanterns' => 'lanterns',
        'copper-brass' => 'copper',
        'trays-platters' => 'copper',
        'vessels-vases' => 'copper',
        'home-accessories' => 'accessories',
        'cushions-throws' => 'accessories',
        'mirrors-wall-art' => 'accessories',
    ];

    public function handle(): int
    {
        $artwork = new ArtworkGenerator;
        $force = (bool) $this->option('force');
        $made = 0;

        $images = ProductImage::with('product.category')->get();
        $bar = $this->output->createProgressBar($images->count() + Category::count() + Banner::count());

        foreach ($images as $image) {
            $motif = self::MOTIFS[$image->product?->category?->slug ?? ''] ?? 'story';

            if ($force || ! $artwork->exists($image->path)) {
                $artwork->make($image->path, $motif, basename($image->path, '.jpg'), 1200, 1500);
                $made++;
            }

            $bar->advance();
        }

        foreach (Category::all() as $category) {
            $motif = self::MOTIFS[$category->slug] ?? 'story';

            if ($category->image_path && ($force || ! $artwork->exists($category->image_path))) {
                $artwork->make($category->image_path, $motif, $category->slug, 900, 1100);
                $made++;
            }

            if ($category->banner_path && ($force || ! $artwork->exists($category->banner_path))) {
                $artwork->make($category->banner_path, $motif, $category->slug.'-banner', 1920, 900);
                $made++;
            }

            $bar->advance();
        }

        foreach (Banner::all() as $index => $banner) {
            $motif = match ($banner->placement) {
                'promo' => 'ramadan',
                default => $index % 2 === 0 ? 'story' : 'copper',
            };

            if ($banner->image_path && ($force || ! $artwork->exists($banner->image_path))) {
                $artwork->make($banner->image_path, $motif, 'banner-'.$index, 1920, 1080);
                $made++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->components->info("{$made} artwork file(s) generated.");

        return self::SUCCESS;
    }
}
