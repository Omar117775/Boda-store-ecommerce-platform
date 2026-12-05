<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Governorate;
use Illuminate\Database\Seeder;

class GovernorateSeeder extends Seeder
{
    /**
     * The 27 Egyptian governorates, ordered by delivery priority
     * (the metropolitan ones first, where most orders come from).
     */
    private const DATA = [
        ['CAI', 'Cairo', 'القاهرة', ['Nasr City|مدينة نصر', 'Heliopolis|مصر الجديدة', 'Maadi|المعادي', 'Zamalek|الزمالك', 'New Cairo|القاهرة الجديدة', 'Shubra|شبرا', 'Downtown|وسط البلد', 'Helwan|حلوان']],
        ['GIZ', 'Giza', 'الجيزة', ['Dokki|الدقي', 'Mohandessin|المهندسين', 'Haram|الهرم', 'Faisal|فيصل', '6th of October|السادس من أكتوبر', 'Sheikh Zayed|الشيخ زايد', 'Imbaba|إمبابة']],
        ['ALX', 'Alexandria', 'الإسكندرية', ['Smouha|سموحة', 'Sidi Gaber|سيدي جابر', 'Montazah|المنتزه', 'Agami|العجمي', 'Miami|ميامي', 'Gleem|جليم']],
        ['QLY', 'Qalyubia', 'القليوبية', ['Banha|بنها', 'Shubra El Kheima|شبرا الخيمة', 'Qalyub|قليوب', 'Khanka|الخانكة']],
        ['DKH', 'Dakahlia', 'الدقهلية', ['Mansoura|المنصورة', 'Mit Ghamr|ميت غمر', 'Talkha|طلخا', 'Dekernes|دكرنس']],
        ['SHR', 'Sharqia', 'الشرقية', ['Zagazig|الزقازيق', '10th of Ramadan|العاشر من رمضان', 'Belbeis|بلبيس', 'Abu Hammad|أبو حماد']],
        ['GHR', 'Gharbia', 'الغربية', ['Tanta|طنطا', 'El Mahalla El Kubra|المحلة الكبرى', 'Kafr El Zayat|كفر الزيات', 'Zefta|زفتى']],
        ['MNF', 'Menofia', 'المنوفية', ['Shebin El Kom|شبين الكوم', 'Menouf|منوف', 'Sadat City|مدينة السادات', 'Ashmoun|أشمون']],
        ['BEH', 'Beheira', 'البحيرة', ['Damanhour|دمنهور', 'Kafr El Dawar|كفر الدوار', 'Rashid|رشيد', 'Edku|إدكو']],
        ['KFS', 'Kafr El Sheikh', 'كفر الشيخ', ['Kafr El Sheikh|كفر الشيخ', 'Desouk|دسوق', 'Baltim|بلطيم']],
        ['DAM', 'Damietta', 'دمياط', ['Damietta|دمياط', 'New Damietta|دمياط الجديدة', 'Ras El Bar|رأس البر']],
        ['PTS', 'Port Said', 'بورسعيد', ['Port Said|بورسعيد', 'Port Fouad|بورفؤاد']],
        ['ISM', 'Ismailia', 'الإسماعيلية', ['Ismailia|الإسماعيلية', 'Fayed|فايد', 'Qantara|القنطرة']],
        ['SUZ', 'Suez', 'السويس', ['Suez|السويس', 'Ain Sokhna|العين السخنة']],
        ['FYM', 'Fayoum', 'الفيوم', ['Fayoum|الفيوم', 'Ibsheway|إبشواي', 'Sinnuris|سنورس']],
        ['BNS', 'Beni Suef', 'بني سويف', ['Beni Suef|بني سويف', 'El Wasta|الواسطى', 'Nasser|ناصر']],
        ['MNY', 'Minya', 'المنيا', ['Minya|المنيا', 'Mallawi|ملوي', 'Beni Mazar|بني مزار']],
        ['AST', 'Assiut', 'أسيوط', ['Assiut|أسيوط', 'Dairut|ديروط', 'Abnub|أبنوب']],
        ['SHG', 'Sohag', 'سوهاج', ['Sohag|سوهاج', 'Akhmim|أخميم', 'Girga|جرجا']],
        ['QNA', 'Qena', 'قنا', ['Qena|قنا', 'Nag Hammadi|نجع حمادي', 'Qus|قوص']],
        ['LXR', 'Luxor', 'الأقصر', ['Luxor|الأقصر', 'Esna|إسنا', 'Armant|أرمنت']],
        ['ASW', 'Aswan', 'أسوان', ['Aswan|أسوان', 'Kom Ombo|كوم أمبو', 'Edfu|إدفو']],
        ['RSS', 'Red Sea', 'البحر الأحمر', ['Hurghada|الغردقة', 'Safaga|سفاجا', 'Marsa Alam|مرسى علم', 'El Gouna|الجونة']],
        ['MAT', 'Matrouh', 'مطروح', ['Marsa Matrouh|مرسى مطروح', 'El Alamein|العلمين', 'Siwa|سيوة']],
        ['NSI', 'North Sinai', 'شمال سيناء', ['Arish|العريش', 'Bir al-Abd|بئر العبد']],
        ['SSI', 'South Sinai', 'جنوب سيناء', ['Sharm El Sheikh|شرم الشيخ', 'Dahab|دهب', 'Nuweiba|نويبع', 'Saint Catherine|سانت كاترين']],
        ['NVL', 'New Valley', 'الوادي الجديد', ['Kharga|الخارجة', 'Dakhla|الداخلة', 'Farafra|الفرافرة']],
    ];

    public function run(): void
    {
        foreach (self::DATA as $index => [$code, $nameEn, $nameAr, $cities]) {
            $governorate = Governorate::firstOrCreate(
                ['code' => $code],
                ['name_en' => $nameEn, 'name_ar' => $nameAr, 'is_active' => true, 'sort_order' => $index],
            );

            foreach ($cities as $cityIndex => $city) {
                [$cityEn, $cityAr] = explode('|', $city);

                City::firstOrCreate(
                    ['governorate_id' => $governorate->id, 'name_en' => $cityEn],
                    ['name_ar' => $cityAr, 'is_active' => true, 'sort_order' => $cityIndex],
                );
            }
        }
    }
}
