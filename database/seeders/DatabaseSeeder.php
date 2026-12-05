<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SettingSeeder::class,
            GovernorateSeeder::class,
            ShippingSeeder::class,
            CatalogSeeder::class,
            ContentSeeder::class,
        ]);

        // Demo customers and reviews have known passwords and invented text:
        // they must never reach a production database.
        if (! app()->isProduction()) {
            $this->call(ReviewSeeder::class);
        }
    }
}
