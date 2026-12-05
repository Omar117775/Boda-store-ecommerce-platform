<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Support\ArtworkGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    private ArtworkGenerator $artwork;

    /** Category tree: slug => [name_en, name_ar, motif, description_en, description_ar, children]. */
    private const CATEGORIES = [
        ['curtains', 'Curtains', 'الستائر', 'curtains',
            'Floor-length drapery woven in Egyptian cotton, linen and jacquard — made to measure for the way light moves through your rooms.',
            'ستائر بطول الأرض منسوجة من القطن المصري والكتان والجاكار، تُفصَّل بمقاسك لتتحكم في ضوء غرفتك كما تحب.',
            [
                ['blackout-curtains', 'Blackout Curtains', 'ستائر بلاك أوت'],
                ['sheer-curtains', 'Sheer Curtains', 'ستائر شيفون'],
                ['jacquard-curtains', 'Jacquard Curtains', 'ستائر جاكار'],
            ],
        ],
        ['ramadan-decorations', 'Ramadan Decorations', 'زينة رمضان', 'ramadan',
            'A seasonal collection assembled once a year: table settings, textiles and hanging pieces that turn the month into an occasion.',
            'مجموعة موسمية تُجمَّع مرة كل عام: مفارش ومنسوجات وقطع معلقة تجعل من الشهر مناسبة حقيقية.',
            [
                ['ramadan-textiles', 'Ramadan Textiles', 'منسوجات رمضان'],
                ['ramadan-hanging', 'Hanging Decorations', 'زينة معلقة'],
            ],
        ],
        ['lanterns', 'Lanterns', 'الفوانيس', 'lanterns',
            'Fawanees pierced and soldered by hand in Old Cairo, from the small brass table piece to the floor-standing statement lantern.',
            'فوانيس مُخرَّمة ومُلحَّمة يدويًا في القاهرة القديمة، من القطعة النحاسية الصغيرة إلى الفانوس الأرضي الكبير.',
            [
                ['table-lanterns', 'Table Lanterns', 'فوانيس طاولة'],
                ['floor-lanterns', 'Floor Lanterns', 'فوانيس أرضية'],
                ['hanging-lanterns', 'Hanging Lanterns', 'فوانيس معلقة'],
            ],
        ],
        ['copper-brass', 'Copper & Brass', 'النحاس', 'copper',
            'Hand-hammered trays, vessels and serving pieces from the Khan El Khalili workshops, finished in antique, polished or patina.',
            'صواني وأوانٍ وأطقم تقديم مطروقة يدويًا من ورش خان الخليلي، بتشطيب عتيق أو مصقول أو مؤكسد.',
            [
                ['trays-platters', 'Trays & Platters', 'صواني وأطباق'],
                ['vessels-vases', 'Vessels & Vases', 'أوانٍ ومزهريات'],
            ],
        ],
        ['home-accessories', 'Home Accessories', 'إكسسوارات المنزل', 'accessories',
            'The finishing layer — cushions, mirrors, candle holders and objects that give a room its last ten per cent.',
            'الطبقة الأخيرة من التنسيق: وسائد ومرايا وحوامل شموع وقطع تمنح الغرفة لمستها الأخيرة.',
            [
                ['cushions-throws', 'Cushions & Throws', 'وسائد ومفارش'],
                ['mirrors-wall-art', 'Mirrors & Wall Art', 'مرايا وفن حائطي'],
            ],
        ],
    ];

    public function run(): void
    {
        $this->artwork = new ArtworkGenerator;

        $categories = $this->seedCategories();

        foreach ($this->products() as $data) {
            $this->seedProduct($data, $categories);
        }
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $map = [];

        foreach (self::CATEGORIES as $order => [$slug, $nameEn, $nameAr, $motif, $descEn, $descAr, $children]) {
            $banner = "catalog/categories/{$slug}-banner.jpg";

            if (! $this->artwork->exists($banner)) {
                $this->artwork->make($banner, $motif, $slug.'-banner', 1920, 900);
            }

            $image = "catalog/categories/{$slug}.jpg";

            if (! $this->artwork->exists($image)) {
                $this->artwork->make($image, $motif, $slug, 900, 1100);
            }

            $category = Category::firstOrCreate(['slug' => $slug], [
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'description_en' => $descEn,
                'description_ar' => $descAr,
                'image_path' => $image,
                'banner_path' => $banner,
                'sort_order' => $order,
                'is_active' => true,
                'is_featured' => true,
                'meta_title_en' => "{$nameEn} — BODA STORE",
                'meta_title_ar' => "{$nameAr} — بودا ستور",
                'meta_description_en' => Str::limit($descEn, 155),
                'meta_description_ar' => Str::limit($descAr, 155),
            ]);

            $map[$slug] = $category;

            foreach ($children as $childOrder => [$childSlug, $childEn, $childAr]) {
                $map[$childSlug] = Category::firstOrCreate(['slug' => $childSlug], [
                    'parent_id' => $category->id,
                    'name_en' => $childEn,
                    'name_ar' => $childAr,
                    'sort_order' => $childOrder,
                    'is_active' => true,
                ]);
            }
        }

        return $map;
    }

    /**
     * Products carry category-appropriate options: curtains are sized by width
     * and drop, lanterns by size and finish, copper by finish only. Nothing is
     * forced into a single variant shape.
     */
    private function products(): array
    {
        return [
            // ------------------------------------------------------------ curtains
            [
                'sku' => 'BD-CUR-001', 'category' => 'blackout-curtains', 'motif' => 'curtains',
                'name_en' => 'Nile Linen Blackout Drape', 'name_ar' => 'ستارة بلاك أوت كتان النيل',
                'short_en' => 'Triple-weave Egyptian linen that blocks the afternoon sun without flattening the room.',
                'short_ar' => 'كتان مصري ثلاثي النسج يحجب شمس الظهيرة دون أن يُطفئ روح الغرفة.',
                'desc_en' => 'A heavyweight blackout drape in Egyptian linen, backed with a woven blocking layer rather than a plastic coating — so it still falls and folds like cloth. Pinch-pleat heading, lead-weighted hem, and a dense weave that cuts street noise as well as light.',
                'desc_ar' => 'ستارة بلاك أوت ثقيلة من الكتان المصري، مبطنة بطبقة حاجبة منسوجة بدلًا من الطبقة البلاستيكية، فتظل تتهدل وتنثني كالقماش الحقيقي. رأس بليسيه مزدوج، وحاشية مثقلة بالرصاص، ونسيج كثيف يخفّض ضجيج الشارع كما يحجب الضوء.',
                'price' => 2850, 'sale' => 2280, 'featured' => true, 'best' => true,
                'options' => [
                    ['Width', 'العرض', 'button', [['140 cm', '١٤٠ سم'], ['180 cm', '١٨٠ سم'], ['240 cm', '٢٤٠ سم']]],
                    ['Drop', 'الارتفاع', 'button', [['260 cm', '٢٦٠ سم'], ['300 cm', '٣٠٠ سم']]],
                    ['Colour', 'اللون', 'swatch', [['Warm Ivory', 'عاجي دافئ', '#F4EFE6'], ['Forest', 'أخضر داكن', '#183B35'], ['Charcoal', 'فحمي', '#292722']]],
                ],
                'specs' => [
                    ['Fabric', 'الخامة', '100% Egyptian linen, triple weave', 'كتان مصري ١٠٠٪، نسج ثلاثي'],
                    ['Heading', 'الرأس', 'Pinch pleat', 'بليسيه مزدوج'],
                    ['Light blocking', 'حجب الضوء', 'Up to 96%', 'حتى ٩٦٪'],
                    ['Care', 'العناية', 'Dry clean recommended', 'يُفضّل التنظيف الجاف'],
                ],
            ],
            [
                'sku' => 'BD-CUR-002', 'category' => 'sheer-curtains', 'motif' => 'curtains',
                'name_en' => 'Zamalek Sheer Panel', 'name_ar' => 'ستارة شيفون الزمالك',
                'short_en' => 'A whisper-weight voile that turns harsh Cairo light into something usable.',
                'short_ar' => 'شيفون خفيف كالهمس يحوّل ضوء القاهرة الحاد إلى إضاءة لطيفة.',
                'desc_en' => 'Loomed at a low density so the weave stays visible against the window. Hangs from a concealed tape, drapes in deep soft folds, and layers under heavier drapery without crowding the rail.',
                'desc_ar' => 'منسوج بكثافة منخفضة ليظل النسيج ظاهرًا أمام النافذة. يُعلَّق بشريط مخفي، ويتهدل في طيات عميقة ناعمة، ويمكن تركيبه أسفل الستائر الثقيلة دون ازدحام على السكة.',
                'price' => 1150, 'sale' => null, 'featured' => true, 'new' => true,
                'options' => [
                    ['Width', 'العرض', 'button', [['140 cm', '١٤٠ سم'], ['200 cm', '٢٠٠ سم'], ['280 cm', '٢٨٠ سم']]],
                    ['Colour', 'اللون', 'swatch', [['Ivory', 'عاجي', '#F4EFE6'], ['Sand', 'رملي', '#DCD0BC']]],
                ],
                'specs' => [
                    ['Fabric', 'الخامة', 'Polyester voile', 'شيفون بوليستر'],
                    ['Weight', 'الوزن', '60 gsm', '٦٠ جم/م²'],
                    ['Care', 'العناية', 'Machine wash cold, hang dry', 'غسيل بارد بالغسالة، تجفيف بالتعليق'],
                ],
            ],
            [
                'sku' => 'BD-CUR-003', 'category' => 'jacquard-curtains', 'motif' => 'curtains',
                'name_en' => 'Mamluk Jacquard Curtain', 'name_ar' => 'ستارة جاكار المملوكي',
                'short_en' => 'A geometric jacquard drawn from Mamluk stonework, woven in copper on deep green.',
                'short_ar' => 'نقش جاكار هندسي مستوحى من النقش المملوكي، منسوج بالنحاسي على الأخضر الداكن.',
                'desc_en' => 'The repeat is taken from a fourteenth-century stone screen and redrawn at upholstery scale. Woven, not printed, so the pattern reads from both sides and does not crack with age.',
                'desc_ar' => 'التكرار مأخوذ من مشربية حجرية من القرن الرابع عشر وأعيد رسمه بمقياس المفروشات. منسوج وليس مطبوعًا، فيظهر النقش من الوجهين ولا يتشقق مع الزمن.',
                'price' => 3950, 'sale' => null, 'best' => true,
                'options' => [
                    ['Width', 'العرض', 'button', [['180 cm', '١٨٠ سم'], ['240 cm', '٢٤٠ سم']]],
                    ['Colour', 'اللون', 'swatch', [['Forest / Copper', 'أخضر / نحاسي', '#183B35'], ['Charcoal / Gold', 'فحمي / ذهبي', '#292722']]],
                ],
                'specs' => [
                    ['Fabric', 'الخامة', 'Cotton-viscose jacquard', 'جاكار قطن وفيسكوز'],
                    ['Pattern repeat', 'تكرار النقش', '64 cm', '٦٤ سم'],
                    ['Lining', 'البطانة', 'Unlined', 'بدون بطانة'],
                ],
            ],

            // ------------------------------------------------------------ lanterns
            [
                'sku' => 'BD-LAN-001', 'category' => 'floor-lanterns', 'motif' => 'lanterns',
                'name_en' => 'Khan El Khalili Floor Fanous', 'name_ar' => 'فانوس خان الخليلي الأرضي',
                'short_en' => 'A metre of pierced brass that throws star patterns across the floor.',
                'short_ar' => 'متر من النحاس المخرّم يرسم نجومًا من الضوء على الأرض.',
                'desc_en' => 'Cut, pierced and soldered by a single workshop in Khan El Khalili. The panels are set at slightly different angles so the cast pattern shifts as you walk past it. Wired for a standard E27 bulb or left unwired for candles.',
                'desc_ar' => 'يُقص ويُخرَّم ويُلحَّم في ورشة واحدة بخان الخليلي. الألواح مركّبة بزوايا مختلفة قليلًا، فيتغيّر النقش المنعكس كلما مررت بجواره. مُجهَّز لمبة E27 أو يُترك بدون كهرباء للشموع.',
                'price' => 4200, 'sale' => 3570, 'featured' => true, 'best' => true,
                'options' => [
                    ['Height', 'الارتفاع', 'button', [['70 cm', '٧٠ سم'], ['100 cm', '١٠٠ سم'], ['130 cm', '١٣٠ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Antique Brass', 'نحاس عتيق', '#C5A66A'], ['Burnished Copper', 'نحاس محروق', '#B8734D']]],
                    ['Lighting', 'الإضاءة', 'button', [['Wired E27', 'مجهّز كهرباء E27'], ['Candle', 'شمعة']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Hand-pierced brass', 'نحاس أصفر مخرّم يدويًا'],
                    ['Glass', 'الزجاج', 'Coloured cathedral glass', 'زجاج ملون'],
                    ['Base diameter', 'قطر القاعدة', '32 cm', '٣٢ سم'],
                    ['Origin', 'المنشأ', 'Khan El Khalili, Cairo', 'خان الخليلي، القاهرة'],
                ],
            ],
            [
                'sku' => 'BD-LAN-002', 'category' => 'table-lanterns', 'motif' => 'lanterns',
                'name_en' => 'Sayeda Table Lantern', 'name_ar' => 'فانوس السيدة للطاولة',
                'short_en' => 'Small enough for a side table, detailed enough to be the reason you look at it.',
                'short_ar' => 'صغير بما يكفي لطاولة جانبية، ودقيق بما يكفي ليكون سبب نظرك إليه.',
                'desc_en' => 'A compact six-panel fanous in brass with amber glass. Takes a tealight or a small LED candle; the pierced crown vents the heat so the brass stays comfortable to move.',
                'desc_ar' => 'فانوس صغير بستة أوجه من النحاس وزجاج كهرماني. يتسع لشمعة صغيرة أو شمعة LED؛ التاج المخرّم يصرّف الحرارة فيظل النحاس مريحًا عند حمله.',
                'price' => 780, 'sale' => null, 'new' => true,
                'options' => [
                    ['Size', 'المقاس', 'button', [['22 cm', '٢٢ سم'], ['30 cm', '٣٠ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Antique Brass', 'نحاس عتيق', '#C5A66A'], ['Blackened', 'نحاس مؤكسد', '#292722']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Brass with amber glass', 'نحاس مع زجاج كهرماني'],
                    ['Candle', 'الشمعة', 'Tealight or LED', 'شمعة صغيرة أو LED'],
                ],
            ],
            [
                'sku' => 'BD-LAN-003', 'category' => 'hanging-lanterns', 'motif' => 'lanterns',
                'name_en' => 'Moucharabieh Pendant', 'name_ar' => 'نجفة المشربية',
                'short_en' => 'A hanging lantern whose lattice is cut from the same drawing as a mashrabiya screen.',
                'short_ar' => 'نجفة معلقة شبكتها مقصوصة من نفس رسم المشربية التقليدية.',
                'desc_en' => 'Suspended on an adjustable brass chain, the lattice casts a dense, even pattern rather than a few hard shapes — the result is a room that feels lit, not spotlit.',
                'desc_ar' => 'معلقة بسلسلة نحاسية قابلة للضبط، وشبكتها تُلقي نقشًا كثيفًا متساويًا بدل بضعة أشكال حادة، فتبدو الغرفة مضاءة لا مُسلَّطًا عليها الضوء.',
                'price' => 2650, 'sale' => null, 'featured' => true,
                'options' => [
                    ['Diameter', 'القطر', 'button', [['35 cm', '٣٥ سم'], ['50 cm', '٥٠ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Antique Brass', 'نحاس عتيق', '#C5A66A'], ['Burnished Copper', 'نحاس محروق', '#B8734D']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Pierced brass', 'نحاس مخرّم'],
                    ['Chain', 'السلسلة', 'Adjustable, up to 120 cm', 'قابلة للضبط حتى ١٢٠ سم'],
                    ['Fitting', 'الدوّاية', 'E27', 'E27'],
                ],
            ],

            // -------------------------------------------------------- copper & brass
            [
                'sku' => 'BD-COP-001', 'category' => 'trays-platters', 'motif' => 'copper',
                'name_en' => 'Hammered Copper Serving Tray', 'name_ar' => 'صينية نحاس مطروقة',
                'short_en' => 'Every dimple is a hammer strike. There are roughly four thousand of them.',
                'short_ar' => 'كل نقرة هي ضربة مطرقة. وعددها نحو أربعة آلاف.',
                'desc_en' => 'Raised from a single copper disc over three days. Tinned on the inside so it is safe for food, left bare on the back where the hammer marks are clearest. No two are identical and none of them are meant to be.',
                'desc_ar' => 'تُشكَّل من قرص نحاسي واحد على مدى ثلاثة أيام. مُبيَّضة من الداخل لتكون آمنة للطعام، ومتروكة على طبيعتها من الخلف حيث تظهر آثار المطرقة بوضوح. لا توجد قطعتان متطابقتان، ولا يُفترض بهما ذلك.',
                'price' => 1850, 'sale' => 1480, 'best' => true, 'featured' => true,
                'options' => [
                    ['Diameter', 'القطر', 'button', [['40 cm', '٤٠ سم'], ['55 cm', '٥٥ سم'], ['70 cm', '٧٠ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Natural Copper', 'نحاس طبيعي', '#B8734D'], ['Antique Patina', 'باتينا عتيقة', '#6B3F28']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Solid copper, tinned interior', 'نحاس خالص، مُبيَّض من الداخل'],
                    ['Thickness', 'السماكة', '1.2 mm', '١٫٢ مم'],
                    ['Food safe', 'آمن للطعام', 'Yes, tinned surface', 'نعم، السطح مُبيَّض'],
                    ['Care', 'العناية', 'Hand wash, dry immediately', 'غسيل يدوي والتجفيف فورًا'],
                ],
            ],
            [
                'sku' => 'BD-COP-002', 'category' => 'vessels-vases', 'motif' => 'copper',
                'name_en' => 'Aswan Brass Vessel', 'name_ar' => 'إناء أسوان النحاسي',
                'short_en' => 'A tall spun-brass vessel with the proportions of a water jar.',
                'short_ar' => 'إناء نحاسي مغزول طويل بنسب القُلّة التقليدية.',
                'desc_en' => 'Spun rather than cast, so the walls stay thin and the piece stays liftable. Reads as sculpture when empty and holds dried stems well when it is not.',
                'desc_ar' => 'مغزول لا مصبوب، فتظل جدرانه رفيعة ويسهل حمله. يبدو كقطعة نحتية وهو فارغ، ويحتضن الأغصان المجففة جيدًا حين يمتلئ.',
                'price' => 1320, 'sale' => null, 'new' => true,
                'options' => [
                    ['Height', 'الارتفاع', 'button', [['28 cm', '٢٨ سم'], ['42 cm', '٤٢ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Polished Brass', 'نحاس مصقول', '#C5A66A'], ['Blackened Brass', 'نحاس مؤكسد', '#292722']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Spun brass', 'نحاس مغزول'],
                    ['Watertight', 'مقاوم للماء', 'No — use with dried stems', 'لا — يُستخدم مع الأغصان المجففة'],
                ],
            ],

            // ------------------------------------------------------- ramadan
            [
                'sku' => 'BD-RAM-001', 'category' => 'ramadan-textiles', 'motif' => 'ramadan',
                'name_en' => 'Ramadan Khayamiya Table Runner', 'name_ar' => 'مفرش سفرة خيامية رمضان',
                'short_en' => 'Appliquéd by hand in the Tentmakers Street tradition, three metres of it.',
                'short_ar' => 'مُطرَّز يدويًا على طريقة شارع الخيامية، بطول ثلاثة أمتار.',
                'desc_en' => 'Cut-and-stitch appliqué on heavy cotton, done the way the tentmakers of El Khayamiya have done it for generations. Folds flat for eleven months and comes out looking like it matters.',
                'desc_ar' => 'تطريز بالقص والخياطة على قطن ثقيل، بالطريقة التي يعمل بها خيامية القاهرة منذ أجيال. يُطوى مسطحًا أحد عشر شهرًا، ثم يخرج وكأنه جديد ومهم.',
                'price' => 1450, 'sale' => 1160, 'featured' => true,
                'options' => [
                    ['Length', 'الطول', 'button', [['180 cm', '١٨٠ سم'], ['240 cm', '٢٤٠ سم'], ['300 cm', '٣٠٠ سم']]],
                ],
                'specs' => [
                    ['Technique', 'التقنية', 'Hand appliqué (khayamiya)', 'تطريز يدوي (خيامية)'],
                    ['Fabric', 'الخامة', 'Heavy cotton canvas', 'قماش قطني ثقيل'],
                    ['Width', 'العرض', '45 cm', '٤٥ سم'],
                ],
            ],
            [
                'sku' => 'BD-RAM-002', 'category' => 'ramadan-hanging', 'motif' => 'ramadan',
                'name_en' => 'Crescent Garland Set', 'name_ar' => 'طقم زينة الهلال',
                'short_en' => 'Brass crescents and stars on a cotton cord — the opposite of plastic bunting.',
                'short_ar' => 'أهلّة ونجوم نحاسية على حبل قطني — النقيض تمامًا من الزينة البلاستيكية.',
                'desc_en' => 'Twelve laser-cut brass pieces strung on waxed cotton, long enough to run a doorway or a mantel. Packed in a cloth bag so the set survives to next Ramadan.',
                'desc_ar' => 'اثنتا عشرة قطعة نحاسية مقصوصة بالليزر على حبل قطني مشمّع، بطول يكفي لمدخل أو رفّ. تأتي في كيس قماشي لتبقى صالحة حتى رمضان القادم.',
                'price' => 620, 'sale' => null, 'new' => true, 'best' => true,
                'options' => [
                    ['Finish', 'التشطيب', 'swatch', [['Antique Gold', 'ذهبي عتيق', '#C5A66A'], ['Copper', 'نحاسي', '#B8734D']]],
                ],
                'specs' => [
                    ['Length', 'الطول', '3 m', '٣ م'],
                    ['Pieces', 'عدد القطع', '12', '١٢'],
                    ['Material', 'الخامة', 'Laser-cut brass, waxed cotton cord', 'نحاس مقصوص بالليزر وحبل قطني مشمّع'],
                ],
            ],

            // -------------------------------------------------- home accessories
            [
                'sku' => 'BD-ACC-001', 'category' => 'cushions-throws', 'motif' => 'accessories',
                'name_en' => 'Siwa Wool Cushion', 'name_ar' => 'وسادة صوف سيوة',
                'short_en' => 'Handwoven in Siwa on a floor loom, with the irregularities that implies.',
                'short_ar' => 'منسوجة يدويًا في سيوة على نول أرضي، بكل ما يحمله ذلك من تفاوت طبيعي.',
                'desc_en' => 'Undyed desert wool with a woven band in copper and charcoal. Feather-filled, hidden zip, cover removable for cleaning.',
                'desc_ar' => 'صوف صحراوي غير مصبوغ مع شريط منسوج بالنحاسي والفحمي. محشوة بالريش، بسوستة مخفية، والغطاء قابل للفك والغسيل.',
                'price' => 540, 'sale' => null,
                'options' => [
                    ['Size', 'المقاس', 'button', [['45 × 45 cm', '٤٥ × ٤٥ سم'], ['60 × 60 cm', '٦٠ × ٦٠ سم']]],
                    ['Colour', 'اللون', 'swatch', [['Natural', 'طبيعي', '#DCD0BC'], ['Charcoal Band', 'شريط فحمي', '#292722']]],
                ],
                'specs' => [
                    ['Material', 'الخامة', 'Handwoven wool', 'صوف منسوج يدويًا'],
                    ['Filling', 'الحشو', 'Feather insert included', 'حشوة ريش مرفقة'],
                ],
            ],
            [
                'sku' => 'BD-ACC-002', 'category' => 'mirrors-wall-art', 'motif' => 'accessories',
                'name_en' => 'Arched Brass Mirror', 'name_ar' => 'مرآة نحاسية مقوّسة',
                'short_en' => 'The arch is the point — it borrows a doorway and puts it on your wall.',
                'short_ar' => 'القوس هو الفكرة — يستعير شكل المدخل ويضعه على حائطك.',
                'desc_en' => 'A brass-framed mirror whose arch is taken from a Fatimid doorway. Hung alone it reads as architecture; hung in a pair it reads as a corridor.',
                'desc_ar' => 'مرآة بإطار نحاسي قوسها مأخوذ من مدخل فاطمي. مُعلَّقة وحدها تبدو عنصرًا معماريًا، ومُعلَّقة في زوج تبدو ممرًا.',
                'price' => 2250, 'sale' => 1800, 'featured' => true,
                'options' => [
                    ['Size', 'المقاس', 'button', [['60 × 90 cm', '٦٠ × ٩٠ سم'], ['80 × 120 cm', '٨٠ × ١٢٠ سم']]],
                    ['Finish', 'التشطيب', 'swatch', [['Antique Brass', 'نحاس عتيق', '#C5A66A'], ['Burnished Copper', 'نحاس محروق', '#B8734D']]],
                ],
                'specs' => [
                    ['Frame', 'الإطار', 'Solid brass', 'نحاس خالص'],
                    ['Glass', 'الزجاج', '5 mm silvered float glass', 'زجاج مفضض ٥ مم'],
                    ['Mounting', 'التركيب', 'French cleat included', 'حامل حائطي مرفق'],
                ],
            ],
            [
                'sku' => 'BD-ACC-003', 'category' => 'home-accessories', 'motif' => 'accessories',
                'name_en' => 'Alabaster Candle Holder Trio', 'name_ar' => 'ثلاثية حوامل شموع من المرمر',
                'short_en' => 'Turned from Egyptian alabaster, which glows slightly when lit from inside.',
                'short_ar' => 'مخروطة من المرمر المصري الذي يتوهج قليلًا حين يُضاء من الداخل.',
                'desc_en' => 'Three heights in Minya alabaster, each turned from one block. The stone is translucent enough that a lit candle warms the whole piece rather than just the top.',
                'desc_ar' => 'ثلاثة ارتفاعات من مرمر المنيا، كل قطعة مخروطة من كتلة واحدة. الحجر شفاف بما يكفي ليجعل الشمعة تُدفئ القطعة كلها لا طرفها فقط.',
                'price' => 980, 'sale' => null, 'new' => true,
                'options' => [],
                'specs' => [
                    ['Material', 'الخامة', 'Egyptian alabaster', 'مرمر مصري'],
                    ['Heights', 'الارتفاعات', '9 / 13 / 18 cm', '٩ / ١٣ / ١٨ سم'],
                    ['Candle', 'الشمعة', 'Standard taper', 'شمعة رفيعة قياسية'],
                ],
            ],
        ];
    }

    private function seedProduct(array $data, array $categories): void
    {
        $category = $categories[$data['category']];
        $slug = Str::slug($data['name_en']);

        $product = Product::firstOrCreate(['sku' => $data['sku']], [
            'category_id' => $category->id,
            'slug' => $slug,
            'name_en' => $data['name_en'],
            'name_ar' => $data['name_ar'],
            'short_description_en' => $data['short_en'],
            'short_description_ar' => $data['short_ar'],
            'description_en' => $data['desc_en'],
            'description_ar' => $data['desc_ar'],
            'price' => $data['price'],
            'sale_price' => $data['sale'] ?? null,
            'cost_price' => round($data['price'] * 0.55, 2),
            'track_inventory' => true,
            'has_variants' => $data['options'] !== [],
            'stock_quantity' => $data['options'] === [] ? random_int(8, 40) : 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
            'is_featured' => $data['featured'] ?? false,
            'is_best_seller' => $data['best'] ?? false,
            'is_new_arrival' => $data['new'] ?? false,
            'published_at' => now()->subDays(random_int(1, 120)),
            'meta_title_en' => $data['name_en'].' — BODA STORE',
            'meta_title_ar' => $data['name_ar'].' — بودا ستور',
            'meta_description_en' => Str::limit($data['short_en'], 155),
            'meta_description_ar' => Str::limit($data['short_ar'], 155),
        ]);

        $this->seedImages($product, $data['motif']);
        $this->seedSpecifications($product, $data['specs']);

        if ($data['options'] !== []) {
            $this->seedVariants($product, $data['options']);
        }
    }

    private function seedImages(Product $product, string $motif): void
    {
        if ($product->images()->exists()) {
            return;
        }

        foreach (range(1, 3) as $index) {
            $path = "catalog/products/{$product->slug}-{$index}.jpg";

            if (! $this->artwork->exists($path)) {
                $this->artwork->make($path, $motif, $product->slug.'-'.$index, 1200, 1500);
            }

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'alt_en' => $product->name_en,
                'alt_ar' => $product->name_ar,
                'sort_order' => $index,
                'is_primary' => $index === 1,
            ]);
        }
    }

    private function seedSpecifications(Product $product, array $specs): void
    {
        if ($product->specifications()->exists()) {
            return;
        }

        foreach ($specs as $order => [$labelEn, $labelAr, $valueEn, $valueAr]) {
            ProductSpecification::create([
                'product_id' => $product->id,
                'label_en' => $labelEn,
                'label_ar' => $labelAr,
                'value_en' => $valueEn,
                'value_ar' => $valueAr,
                'sort_order' => $order,
            ]);
        }
    }

    /** Builds the cartesian product of the declared options into concrete variants. */
    private function seedVariants(Product $product, array $options): void
    {
        if ($product->variants()->exists()) {
            return;
        }

        $valueGroups = [];

        foreach ($options as $order => [$nameEn, $nameAr, $display, $values]) {
            $option = ProductOption::create([
                'product_id' => $product->id,
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'display_type' => $display,
                'sort_order' => $order,
            ]);

            $group = [];

            foreach ($values as $valueOrder => $value) {
                $group[] = ProductOptionValue::create([
                    'product_option_id' => $option->id,
                    'value_en' => $value[0],
                    'value_ar' => $value[1],
                    'hex_color' => $value[2] ?? null,
                    'sort_order' => $valueOrder,
                ]);
            }

            $valueGroups[] = $group;
        }

        $combinations = $this->cartesian($valueGroups);
        $images = $product->images()->pluck('id')->all();

        foreach ($combinations as $index => $combination) {
            // Larger sizes cost more: a simple, believable uplift per step.
            $uplift = 0;

            foreach ($combination as $position => $value) {
                $uplift += $position === 0 ? $value->sort_order * round((float) $product->price * 0.18, 2) : 0;
            }

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => $product->sku.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'price' => $uplift > 0 ? (float) $product->price + $uplift : null,
                'sale_price' => $uplift > 0 && $product->sale_price ? (float) $product->sale_price + $uplift : null,
                'stock_quantity' => random_int(0, 25),
                'product_image_id' => $images[$index % max(1, count($images))] ?? null,
                'is_active' => true,
            ]);

            $variant->optionValues()->sync(collect($combination)->pluck('id')->all());
        }

        $product->forceFill([
            'stock_quantity' => (int) $product->variants()->sum('stock_quantity'),
        ])->saveQuietly();
    }

    private function cartesian(array $groups): array
    {
        $result = [[]];

        foreach ($groups as $group) {
            $next = [];

            foreach ($result as $combination) {
                foreach ($group as $value) {
                    $next[] = array_merge($combination, [$value]);
                }
            }

            $result = $next;
        }

        return $result;
    }
}
