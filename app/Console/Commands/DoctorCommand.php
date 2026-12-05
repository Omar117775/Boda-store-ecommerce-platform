<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\ShippingRate;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DoctorCommand extends Command
{
    protected $signature = 'boda:doctor';

    protected $description = 'Report the health of the BODA STORE installation (database, catalogue, media, locales)';

    public function handle(): int
    {
        $this->components->info('BODA STORE — installation check');

        $this->checkDatabase();
        $this->checkCatalogue();
        $this->checkMedia();
        $this->checkLocales();

        return self::SUCCESS;
    }

    private function checkDatabase(): void
    {
        try {
            $driver = DB::connection()->getDriverName();
            $version = DB::selectOne('SELECT VERSION() AS v')->v ?? 'unknown';
            $this->components->twoColumnDetail('Database', "{$driver} {$version}");
        } catch (\Throwable $e) {
            $this->components->error('Database unreachable: '.$e->getMessage());

            return;
        }

        $this->components->twoColumnDetail('Admin users', (string) User::role(User::ROLE_ADMIN)->count());
        $this->components->twoColumnDetail('Settings', (string) Setting::query()->count());
        $this->components->twoColumnDetail('Governorates / cities', Governorate::count().' / '.City::count());
        $this->components->twoColumnDetail('Shipping rates', (string) ShippingRate::count());
        $this->components->twoColumnDetail('Coupons', (string) Coupon::count());
        $this->components->twoColumnDetail('Orders', (string) Order::count());
        $this->components->twoColumnDetail('CMS pages', (string) Page::count());
    }

    private function checkCatalogue(): void
    {
        $this->components->twoColumnDetail('Categories', Category::count().' ('.Category::roots()->count().' top level)');
        $this->components->twoColumnDetail('Products', Product::count().' ('.Product::active()->count().' live)');
        $this->components->twoColumnDetail('Variants', (string) ProductVariant::count());
        $this->components->twoColumnDetail('Reviews', Review::count().' ('.Review::where('is_approved', true)->count().' approved)');

        $withoutImage = Product::doesntHave('images')->count();

        if ($withoutImage > 0) {
            $this->components->warn("{$withoutImage} product(s) have no image");
        }

        $orphanVariants = ProductVariant::doesntHave('optionValues')->count();

        if ($orphanVariants > 0) {
            $this->components->warn("{$orphanVariants} variant(s) have no option values");
        }
    }

    private function checkMedia(): void
    {
        $disk = Storage::disk('public');
        $missing = 0;

        foreach (ProductImage::cursor() as $image) {
            if (! $disk->exists($image->path)) {
                $missing++;
            }
        }

        $this->components->twoColumnDetail('Product images on disk', (ProductImage::count() - $missing).' / '.ProductImage::count());

        if ($missing > 0) {
            $this->components->warn("{$missing} image file(s) are missing from the public disk");
        }

        $link = public_path('storage');
        $this->components->twoColumnDetail('public/storage symlink', file_exists($link) ? 'OK' : 'MISSING — run php artisan storage:link');
    }

    private function checkLocales(): void
    {
        foreach (['ar', 'en'] as $locale) {
            $path = lang_path($locale);
            $files = is_dir($path) ? count(glob($path.'/*.php')) : 0;
            $this->components->twoColumnDetail("Translations [{$locale}]", $files.' file(s)');
        }

        $sample = Product::first();

        if ($sample) {
            app()->setLocale('ar');
            $ar = $sample->name;
            app()->setLocale('en');
            $en = $sample->name;

            $this->components->twoColumnDetail('Localised attribute sample', $ar === $en ? 'IDENTICAL (check data)' : "{$en} / {$ar}");
        }
    }
}
