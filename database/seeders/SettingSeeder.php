<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /** group.key => [value, type] */
    private const SETTINGS = [
        'store.name_en' => ['BODA STORE', 'string'],
        'store.name_ar' => ['بودا ستور', 'string'],
        'store.tagline_en' => ['Egyptian craft, composed for the modern interior', 'string'],
        'store.tagline_ar' => ['حرفة مصرية بروح معاصرة', 'string'],
        'store.email' => ['hello@bodastore.eg', 'string'],
        'store.phone' => ['+20 100 000 0000', 'string'],
        'store.whatsapp' => ['+201000000000', 'string'],
        'store.address_en' => ['12 El Gezira St., Zamalek, Cairo, Egypt', 'string'],
        'store.address_ar' => ['١٢ شارع الجزيرة، الزمالك، القاهرة، مصر', 'string'],
        'store.working_hours_en' => ['Saturday – Thursday, 10:00 – 20:00', 'string'],
        'store.working_hours_ar' => ['السبت – الخميس، ١٠:٠٠ – ٢٠:٠٠', 'string'],

        'social.instagram' => ['https://instagram.com/bodastore', 'string'],
        'social.facebook' => ['https://facebook.com/bodastore', 'string'],
        'social.tiktok' => ['', 'string'],
        'social.pinterest' => ['', 'string'],

        'shipping.notice_en' => ['Free standard delivery on orders over 3,500 EGP', 'string'],
        'shipping.notice_ar' => ['شحن عادي مجاني للطلبات فوق ٣٥٠٠ جنيه', 'string'],

        'seo.default_title_en' => ['BODA STORE — Premium Egyptian Home Decor', 'string'],
        'seo.default_title_ar' => ['بودا ستور — ديكورات منزلية مصرية فاخرة', 'string'],
        'seo.default_description_en' => ['Handcrafted curtains, Ramadan lanterns and copper pieces made in Egypt for interiors that are meant to last.', 'string'],
        'seo.default_description_ar' => ['ستائر وفوانيس رمضان وقطع نحاسية مصنوعة يدويًا في مصر، لمساحات صُمّمت لتبقى.', 'string'],

        'homepage.ramadan_section_enabled' => ['1', 'boolean'],
        'homepage.testimonials_enabled' => ['1', 'boolean'],
        'homepage.newsletter_enabled' => ['1', 'boolean'],
    ];

    public function run(): void
    {
        foreach (self::SETTINGS as $path => [$value, $type]) {
            [$group, $key] = explode('.', $path, 2);

            Setting::firstOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => $value, 'type' => $type],
            );
        }

        Setting::flushCache();
    }
}
