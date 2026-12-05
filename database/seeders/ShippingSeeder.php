<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    /** Zone pricing in EGP: governorate code => [standard, express]. */
    private const ZONES = [
        'metro' => ['codes' => ['CAI', 'GIZ', 'QLY'], 'standard' => 50, 'express' => 110, 'days' => [1, 2], 'express_days' => [1, 2]],
        'delta' => ['codes' => ['ALX', 'DKH', 'SHR', 'GHR', 'MNF', 'BEH', 'KFS', 'DAM', 'PTS', 'ISM', 'SUZ'], 'standard' => 70, 'express' => 140, 'days' => [2, 4], 'express_days' => [2, 3]],
        'upper' => ['codes' => ['FYM', 'BNS', 'MNY', 'AST', 'SHG', 'QNA', 'LXR', 'ASW'], 'standard' => 90, 'express' => 170, 'days' => [3, 6], 'express_days' => [3, 5]],
        'remote' => ['codes' => ['RSS', 'MAT', 'NSI', 'SSI', 'NVL'], 'standard' => 120, 'express' => 220, 'days' => [4, 8], 'express_days' => [4, 7]],
    ];

    public function run(): void
    {
        $standard = ShippingMethod::firstOrCreate(
            ['code' => 'standard'],
            [
                'name_en' => 'Standard Delivery',
                'name_ar' => 'الشحن العادي',
                'description_en' => 'Delivered by our partner courier across Egypt.',
                'description_ar' => 'التوصيل عبر شركائنا من شركات الشحن في جميع أنحاء مصر.',
                'base_cost' => 70,
                'free_shipping_threshold' => 3500,
                'estimated_days_min' => 2,
                'estimated_days_max' => 5,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        $express = ShippingMethod::firstOrCreate(
            ['code' => 'express'],
            [
                'name_en' => 'Express Delivery',
                'name_ar' => 'الشحن السريع',
                'description_en' => 'Priority handling and the fastest route available to your governorate.',
                'description_ar' => 'أولوية في التجهيز وأسرع وسيلة توصيل متاحة لمحافظتك.',
                'base_cost' => 150,
                'free_shipping_threshold' => null,
                'estimated_days_min' => 1,
                'estimated_days_max' => 3,
                'is_active' => true,
                'sort_order' => 2,
            ],
        );

        $governorates = Governorate::pluck('id', 'code');

        foreach (self::ZONES as $zone) {
            foreach ($zone['codes'] as $code) {
                if (! isset($governorates[$code])) {
                    continue;
                }

                ShippingRate::firstOrCreate(
                    ['shipping_method_id' => $standard->id, 'governorate_id' => $governorates[$code]],
                    [
                        'cost' => $zone['standard'],
                        'estimated_days_min' => $zone['days'][0] + 1,
                        'estimated_days_max' => $zone['days'][1] + 1,
                    ],
                );

                ShippingRate::firstOrCreate(
                    ['shipping_method_id' => $express->id, 'governorate_id' => $governorates[$code]],
                    [
                        'cost' => $zone['express'],
                        'estimated_days_min' => $zone['express_days'][0],
                        'estimated_days_max' => $zone['express_days'][1],
                    ],
                );
            }
        }
    }
}
