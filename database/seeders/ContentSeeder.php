<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\ArtworkGenerator;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedBanners();
        $this->seedPages();
        $this->seedFaqs();
        $this->seedTestimonials();
        $this->seedCoupons();
    }

    private function seedBanners(): void
    {
        $artwork = new ArtworkGenerator;

        $banners = [
            [
                'placement' => 'hero',
                'eyebrow_en' => 'Autumn / Winter Collection',
                'eyebrow_ar' => 'مجموعة خريف / شتاء',
                'title_en' => 'Rooms that hold the light',
                'title_ar' => 'غرفٌ تحتضن الضوء',
                'subtitle_en' => 'Drapery, lanterns and hand-raised copper, made in Egypt for interiors that are meant to last longer than a season.',
                'subtitle_ar' => 'ستائر وفوانيس ونحاس مطروق باليد، صُنعت في مصر لمساحات تدوم أطول من موسم.',
                'button_label_en' => 'Explore the collection',
                'button_label_ar' => 'استكشف المجموعة',
                'link_url' => '/shop',
                'motif' => 'story',
                'sort_order' => 1,
            ],
            [
                'placement' => 'hero',
                'eyebrow_en' => 'Workshop Series',
                'eyebrow_ar' => 'سلسلة الورشة',
                'title_en' => 'Four thousand hammer strikes',
                'title_ar' => 'أربعة آلاف ضربة مطرقة',
                'subtitle_en' => 'Each copper tray is raised from a single disc over three days in a Khan El Khalili workshop.',
                'subtitle_ar' => 'كل صينية نحاس تُشكَّل من قرص واحد على مدى ثلاثة أيام في ورشة بخان الخليلي.',
                'button_label_en' => 'See copper & brass',
                'button_label_ar' => 'شاهد قسم النحاس',
                'link_url' => '/categories/copper-brass',
                'motif' => 'copper',
                'sort_order' => 2,
            ],
            [
                'placement' => 'promo',
                'eyebrow_en' => 'Seasonal',
                'eyebrow_ar' => 'موسمي',
                'title_en' => 'The Ramadan Collection',
                'title_ar' => 'مجموعة رمضان',
                'subtitle_en' => 'Khayamiya table runners, brass garlands and the lanterns the month is named for.',
                'subtitle_ar' => 'مفارش الخيامية وزينة النحاس والفوانيس التي يُعرف بها الشهر.',
                'button_label_en' => 'Shop Ramadan',
                'button_label_ar' => 'تسوّق رمضان',
                'link_url' => '/categories/ramadan-decorations',
                'motif' => 'ramadan',
                'sort_order' => 1,
            ],
        ];

        foreach ($banners as $index => $banner) {
            $motif = $banner['motif'];
            unset($banner['motif']);

            $path = 'content/banners/'.$banner['placement'].'-'.$motif.'-v2.jpg';

            if (! $artwork->exists($path)) {
                $artwork->make($path, $motif, 'banner-'.$index, 1920, 1080);
            }

            Banner::firstOrCreate(
                ['placement' => $banner['placement'], 'title_en' => $banner['title_en']],
                array_merge($banner, ['image_path' => $path, 'is_active' => true]),
            );
        }
    }

    private function seedPages(): void
    {
        $pages = [
            ['about', 'About BODA STORE', 'عن بودا ستور', $this->aboutEn(), $this->aboutAr()],
            ['shipping-policy', 'Shipping Policy', 'سياسة الشحن', $this->shippingEn(), $this->shippingAr()],
            ['returns-policy', 'Return & Refund Policy', 'سياسة الاستبدال والاسترجاع', $this->returnsEn(), $this->returnsAr()],
            ['privacy-policy', 'Privacy Policy', 'سياسة الخصوصية', $this->privacyEn(), $this->privacyAr()],
            ['terms', 'Terms & Conditions', 'الشروط والأحكام', $this->termsEn(), $this->termsAr()],
        ];

        foreach ($pages as $order => [$slug, $titleEn, $titleAr, $contentEn, $contentAr]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title_en' => $titleEn,
                'title_ar' => $titleAr,
                'content_en' => $contentEn,
                'content_ar' => $contentAr,
                'meta_title_en' => "{$titleEn} — BODA STORE",
                'meta_title_ar' => "{$titleAr} — بودا ستور",
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            ['orders', 'How long does delivery take?', 'كم تستغرق مدة التوصيل؟',
                'Cairo, Giza and Qalyubia are typically 1–2 working days on express and 2–3 on standard. Delta and Canal governorates are 2–4 days, Upper Egypt 3–6, and the Red Sea, Sinai, Matrouh and the New Valley 4–8. You see the estimate for your governorate at checkout before you confirm.',
                'القاهرة والجيزة والقليوبية عادةً من يوم إلى يومين بالشحن السريع، ومن يومين إلى ثلاثة بالعادي. الدلتا ومحافظات القناة من ٢ إلى ٤ أيام، الصعيد من ٣ إلى ٦، والبحر الأحمر وسيناء ومطروح والوادي الجديد من ٤ إلى ٨. يظهر لك التقدير الخاص بمحافظتك عند إتمام الطلب قبل التأكيد.'],
            ['orders', 'Which payment methods do you accept?', 'ما وسائل الدفع المتاحة؟',
                'Cash on Delivery across all governorates. Card and wallet payments through an Egyptian gateway are being added; until that is live we will not take payment online.',
                'الدفع عند الاستلام في جميع المحافظات. ويجري العمل على إضافة الدفع بالبطاقات والمحافظ الإلكترونية عبر بوابة دفع مصرية، ولن نستقبل أي دفع إلكتروني قبل تفعيلها.'],
            ['orders', 'Is delivery free?', 'هل الشحن مجاني؟',
                'Standard delivery is free on orders over 3,500 EGP. Express delivery is always charged at the rate for your governorate.',
                'الشحن العادي مجاني للطلبات التي تتجاوز ٣٥٠٠ جنيه. أما الشحن السريع فيُحتسب دائمًا بسعر محافظتك.'],
            ['products', 'Can curtains be made to my measurements?', 'هل يمكن تفصيل الستائر بمقاسي؟',
                'Standard widths and drops are listed on each product. For anything outside those, contact us with your measurements and we will quote the made-to-measure price before you order.',
                'المقاسات القياسية للعرض والارتفاع مذكورة في صفحة كل منتج. ولأي مقاس خارجها، تواصل معنا بمقاساتك وسنرسل لك سعر التفصيل قبل الطلب.'],
            ['products', 'Why does my copper piece look different from the photo?', 'لماذا تختلف قطعة النحاس عن الصورة؟',
                'Because it was raised by hand. Hammer patterns, patina depth and exact proportions vary between pieces — that variation is the point, not a defect.',
                'لأنها مطروقة يدويًا. نقش المطرقة ودرجة الباتينا والنسب الدقيقة تختلف من قطعة لأخرى، وهذا الاختلاف هو جوهر القطعة لا عيب فيها.'],
            ['products', 'How do I care for brass and copper?', 'كيف أعتني بالنحاس؟',
                'Dust with a dry cloth. For polished finishes, a copper cream twice a year keeps the shine; for antique and patina finishes, leave them alone — the darkening is intended.',
                'امسحها بقطعة قماش جافة. للتشطيب المصقول، استخدم ملمّع نحاس مرتين سنويًا للحفاظ على اللمعان؛ أما التشطيب العتيق والباتينا فاتركها كما هي، فالاغمقاق مقصود.'],
            ['returns', 'Can I return an item?', 'هل يمكنني إرجاع منتج؟',
                'Yes — within 14 days of delivery, unused and in its original packaging. Made-to-measure curtains and personalised pieces are excluded. See the Return & Refund Policy for the full terms.',
                'نعم، خلال ١٤ يومًا من الاستلام، بشرط ألا يكون المنتج مستخدمًا وأن يكون في عبوته الأصلية. ويُستثنى من ذلك الستائر المفصّلة والقطع المخصصة. راجع سياسة الاستبدال والاسترجاع للتفاصيل الكاملة.'],
            ['returns', 'What if something arrives damaged?', 'ماذا لو وصل المنتج تالفًا؟',
                'Tell us within 48 hours with photographs and we will collect it and replace or refund it at our cost.',
                'أبلغنا خلال ٤٨ ساعة مع صور للمنتج، وسنستلمه ونستبدله أو نرد قيمته على نفقتنا.'],
        ];

        foreach ($faqs as $order => [$category, $qEn, $qAr, $aEn, $aAr]) {
            Faq::firstOrCreate(['question_en' => $qEn], [
                'category' => $category,
                'question_ar' => $qAr,
                'answer_en' => $aEn,
                'answer_ar' => $aAr,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }

    private function seedTestimonials(): void
    {
        $testimonials = [
            ['Nour Abdel Rahman', 'نور عبد الرحمن', 'Interior Designer, Cairo', 'مصممة ديكور، القاهرة',
                'I specified the Mamluk jacquard for a Zamalek flat and the client has since ordered it for two more rooms. The weave holds its shape in a way printed fabric never does.',
                'استخدمت جاكار المملوكي في شقة بالزمالك، وطلبه العميل بعدها لغرفتين أخريين. النسيج يحافظ على شكله بطريقة لا يصلها القماش المطبوع أبدًا.', 5],
            ['Youssef Kamal', 'يوسف كمال', 'Alexandria', 'الإسكندرية',
                'Ordered the floor fanous for Ramadan, it arrived in three days to Smouha. The brass is heavier than I expected — in a good way.',
                'طلبت الفانوس الأرضي لرمضان ووصل إلى سموحة في ثلاثة أيام. النحاس أثقل مما توقعت، وهذا في صالحه.', 5],
            ['Mariam Fouad', 'مريم فؤاد', 'New Cairo', 'القاهرة الجديدة',
                'The copper tray has a dent on the rim from the hammer and I was worried at first. Then I understood that is exactly what I paid for.',
                'الصينية النحاسية بها أثر طرق على الحافة وقلقت في البداية، ثم أدركت أن هذا بالضبط ما دفعت ثمنه.', 5],
            ['Omar El Sherbiny', 'عمر الشربيني', 'Architect, Giza', 'معماري، الجيزة',
                'Blackout that still behaves like linen is rare. We used it across a whole villa and the rooms do not feel sealed.',
                'نادر أن تجد بلاك أوت يتصرف كالكتان. استخدمناها في فيلا كاملة، ومع ذلك لا تشعر أن الغرف مغلقة.', 4],
        ];

        foreach ($testimonials as $order => [$nameEn, $nameAr, $roleEn, $roleAr, $quoteEn, $quoteAr, $rating]) {
            Testimonial::firstOrCreate(['author_name_en' => $nameEn], [
                'author_name_ar' => $nameAr,
                'role_en' => $roleEn,
                'role_ar' => $roleAr,
                'quote_en' => $quoteEn,
                'quote_ar' => $quoteAr,
                'rating' => $rating,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }

    private function seedCoupons(): void
    {
        Coupon::firstOrCreate(['code' => 'WELCOME10'], [
            'description_en' => '10% off your first order',
            'description_ar' => 'خصم ١٠٪ على أول طلب',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 1000,
            'max_discount_amount' => 500,
            'starts_at' => now()->subMonth(),
            'expires_at' => now()->addYear(),
            'usage_limit' => 1000,
            'usage_limit_per_customer' => 1,
            'is_active' => true,
        ]);

        Coupon::firstOrCreate(['code' => 'RAMADAN250'], [
            'description_en' => '250 EGP off orders over 2,500 EGP',
            'description_ar' => 'خصم ٢٥٠ جنيهًا على الطلبات فوق ٢٥٠٠ جنيه',
            'type' => 'fixed',
            'value' => 250,
            'min_order_amount' => 2500,
            'starts_at' => now()->subWeek(),
            'expires_at' => now()->addMonths(3),
            'usage_limit' => 500,
            'usage_limit_per_customer' => 2,
            'is_active' => true,
        ]);

        Coupon::firstOrCreate(['code' => 'EXPIRED5'], [
            'description_en' => 'Expired test coupon',
            'description_ar' => 'كوبون منتهي للاختبار',
            'type' => 'percentage',
            'value' => 5,
            'starts_at' => now()->subYear(),
            'expires_at' => now()->subMonth(),
            'is_active' => true,
        ]);
    }

    // ------------------------------------------------------------- page bodies

    private function aboutEn(): string
    {
        return <<<'HTML'
<p>BODA STORE began with a single question: why is it so hard to buy, in Egypt, the things Egypt is best at making?</p>
<p>The workshops are still here. The brass pierced in Khan El Khalili, the appliqué stitched on El Khayamiya Street, the alabaster turned in Minya, the cotton woven in the Delta — all of it still happens, every day, a short drive from where most of us live. What was missing was a way to buy it that respected both the maker and the buyer.</p>
<h2>What we do</h2>
<p>We work directly with eleven workshops across Egypt. We commission in small runs, pay before delivery, and put the workshop's constraints into the product page rather than hiding them. If a copper tray takes three days to raise, we say so. If no two pieces are identical, we say that too.</p>
<h2>What we will not do</h2>
<p>We do not import and relabel. We do not photograph one piece and ship another. We do not describe machine-pressed metal as hand-hammered.</p>
<h2>Where we are</h2>
<p>Our studio is in Zamalek, Cairo. We deliver to all 27 governorates.</p>
HTML;
    }

    private function aboutAr(): string
    {
        return <<<'HTML'
<p>بدأت بودا ستور بسؤال واحد: لماذا يصعب في مصر أن تشتري الأشياء التي تُتقن مصر صناعتها أكثر من غيرها؟</p>
<p>الورش ما زالت هنا. النحاس المخرّم في خان الخليلي، والخيامية المُطرَّزة في شارع الخيامية، والمرمر المخروط في المنيا، والقطن المنسوج في الدلتا — كل ذلك ما زال يحدث كل يوم، على بُعد دقائق من حيث نعيش. الناقص كان طريقة للشراء تحترم الصانع والمشتري معًا.</p>
<h2>ما نقوم به</h2>
<p>نعمل مباشرةً مع إحدى عشرة ورشة في أنحاء مصر. نطلب بكميات صغيرة، وندفع قبل التسليم، ونكتب قيود الورشة في صفحة المنتج بدل إخفائها. إذا كانت الصينية النحاسية تحتاج ثلاثة أيام لتشكيلها، نقول ذلك. وإذا لم تكن هناك قطعتان متطابقتان، نقول ذلك أيضًا.</p>
<h2>ما لا نقوم به</h2>
<p>لا نستورد ونعيد التغليف باسمنا. ولا نصوّر قطعة ونشحن غيرها. ولا نصف المعدن المضغوط آليًا بأنه مطروق يدويًا.</p>
<h2>أين نحن</h2>
<p>الاستوديو في الزمالك بالقاهرة، ونوصّل إلى المحافظات الـ٢٧ جميعها.</p>
HTML;
    }

    private function shippingEn(): string
    {
        return <<<'HTML'
<h2>Delivery times</h2>
<p>Orders placed before 2:00 PM on a working day are dispatched the same day. Estimates by zone, counted in working days from dispatch:</p>
<ul>
<li><strong>Cairo, Giza, Qalyubia</strong> — Standard 2–3 days, Express 1–2 days</li>
<li><strong>Delta &amp; Canal</strong> (Alexandria, Dakahlia, Sharqia, Gharbia, Menofia, Beheira, Kafr El Sheikh, Damietta, Port Said, Ismailia, Suez) — Standard 3–5 days, Express 2–3 days</li>
<li><strong>Upper Egypt</strong> (Fayoum, Beni Suef, Minya, Assiut, Sohag, Qena, Luxor, Aswan) — Standard 4–7 days, Express 3–5 days</li>
<li><strong>Red Sea, Sinai, Matrouh, New Valley</strong> — Standard 5–9 days, Express 4–7 days</li>
</ul>
<h2>Shipping fees</h2>
<p>Fees are calculated by governorate and shown at checkout before you confirm. Standard delivery is free on orders over 3,500 EGP.</p>
<h2>Oversized items</h2>
<p>Floor lanterns over 100 cm and mirrors over 80 × 120 cm travel on a separate schedule. We will call to arrange a delivery window.</p>
<h2>Receiving your order</h2>
<p>Please inspect the parcel before the courier leaves. Cash on Delivery is collected in full, in cash, at the door.</p>
HTML;
    }

    private function shippingAr(): string
    {
        return <<<'HTML'
<h2>مواعيد التوصيل</h2>
<p>الطلبات المسجلة قبل الساعة ٢:٠٠ ظهرًا في يوم عمل تُشحن في اليوم نفسه. التقديرات حسب المنطقة، محسوبة بأيام العمل من تاريخ الشحن:</p>
<ul>
<li><strong>القاهرة والجيزة والقليوبية</strong> — عادي ٢–٣ أيام، سريع ١–٢ يوم</li>
<li><strong>الدلتا والقناة</strong> (الإسكندرية، الدقهلية، الشرقية، الغربية، المنوفية، البحيرة، كفر الشيخ، دمياط، بورسعيد، الإسماعيلية، السويس) — عادي ٣–٥ أيام، سريع ٢–٣ أيام</li>
<li><strong>الصعيد</strong> (الفيوم، بني سويف، المنيا، أسيوط، سوهاج، قنا، الأقصر، أسوان) — عادي ٤–٧ أيام، سريع ٣–٥ أيام</li>
<li><strong>البحر الأحمر وسيناء ومطروح والوادي الجديد</strong> — عادي ٥–٩ أيام، سريع ٤–٧ أيام</li>
</ul>
<h2>رسوم الشحن</h2>
<p>تُحتسب الرسوم حسب المحافظة وتظهر عند إتمام الطلب قبل التأكيد. والشحن العادي مجاني للطلبات فوق ٣٥٠٠ جنيه.</p>
<h2>القطع كبيرة الحجم</h2>
<p>الفوانيس الأرضية التي يزيد ارتفاعها عن ١٠٠ سم والمرايا الأكبر من ٨٠ × ١٢٠ سم تُشحن بجدول منفصل، وسنتصل بك لتحديد موعد مناسب.</p>
<h2>عند الاستلام</h2>
<p>يُرجى فحص الطرد قبل مغادرة المندوب. ويُحصَّل مبلغ الدفع عند الاستلام كاملًا نقدًا عند الباب.</p>
HTML;
    }

    private function returnsEn(): string
    {
        return <<<'HTML'
<h2>Returns</h2>
<p>You may return an item within <strong>14 days</strong> of delivery, provided it is unused and in its original packaging.</p>
<h2>Not returnable</h2>
<ul>
<li>Made-to-measure curtains cut to your dimensions</li>
<li>Personalised or engraved pieces</li>
<li>Items damaged after delivery</li>
</ul>
<h2>Damaged or wrong items</h2>
<p>Contact us within <strong>48 hours</strong> of delivery with photographs. We collect the item at our cost and send a replacement or a full refund, whichever you prefer.</p>
<h2>Refunds</h2>
<p>Cash on Delivery orders are refunded by bank transfer or Vodafone Cash within 7 working days of the returned item reaching us. Return shipping is at your cost unless the item was faulty or incorrect.</p>
<h2>How to start a return</h2>
<p>Email <a href="mailto:hello@bodastore.eg">hello@bodastore.eg</a> or call us with your order number. Orders placed with an account can also be opened from your order history.</p>
HTML;
    }

    private function returnsAr(): string
    {
        return <<<'HTML'
<h2>الاسترجاع</h2>
<p>يمكنك إرجاع المنتج خلال <strong>١٤ يومًا</strong> من الاستلام، بشرط ألا يكون مستخدمًا وأن يكون في عبوته الأصلية.</p>
<h2>غير قابل للاسترجاع</h2>
<ul>
<li>الستائر المفصّلة على مقاساتك</li>
<li>القطع المخصصة أو المحفورة بالاسم</li>
<li>المنتجات التي تلفت بعد الاستلام</li>
</ul>
<h2>المنتجات التالفة أو الخاطئة</h2>
<p>تواصل معنا خلال <strong>٤٨ ساعة</strong> من الاستلام مع صور للمنتج. نستلمه على نفقتنا ونرسل بديلًا أو نرد المبلغ كاملًا، حسب ما تفضّل.</p>
<h2>رد المبالغ</h2>
<p>تُرد مبالغ طلبات الدفع عند الاستلام عبر تحويل بنكي أو فودافون كاش خلال ٧ أيام عمل من وصول المنتج إلينا. وتكون مصاريف الشحن المرتجع على المشتري إلا إذا كان المنتج معيبًا أو خاطئًا.</p>
<h2>كيف تبدأ طلب الإرجاع</h2>
<p>راسلنا على <a href="mailto:hello@bodastore.eg">hello@bodastore.eg</a> أو اتصل بنا مع ذكر رقم الطلب. ويمكن لأصحاب الحسابات فتح الطلب من سجل الطلبات مباشرة.</p>
HTML;
    }

    private function privacyEn(): string
    {
        return <<<'HTML'
<h2>What we collect</h2>
<p>To deliver an order we need your name, phone number, governorate, city and address. An email address is optional and used only for order updates and, if you ask for it, the newsletter.</p>
<h2>What we do not do</h2>
<p>We do not sell, rent or share your personal data with third parties for marketing. Your address and phone number are shared with the courier carrying your parcel, and with nobody else.</p>
<h2>Payment data</h2>
<p>We currently accept Cash on Delivery only and therefore hold no card data at all. When an Egyptian payment gateway is added, card details will be handled by that gateway and never stored on our servers.</p>
<h2>Cookies</h2>
<p>We use a session cookie to keep your cart and your language preference. No advertising or cross-site tracking cookies are set.</p>
<h2>Your rights</h2>
<p>Write to <a href="mailto:hello@bodastore.eg">hello@bodastore.eg</a> to see, correct or delete the data we hold about you.</p>
HTML;
    }

    private function privacyAr(): string
    {
        return <<<'HTML'
<h2>ما نجمعه</h2>
<p>لتوصيل الطلب نحتاج اسمك ورقم هاتفك والمحافظة والمدينة والعنوان. والبريد الإلكتروني اختياري ويُستخدم فقط لتحديثات الطلب، وللنشرة البريدية إن طلبتها.</p>
<h2>ما لا نفعله</h2>
<p>لا نبيع بياناتك الشخصية ولا نؤجرها ولا نشاركها مع أي جهة لأغراض تسويقية. ويُشارَك عنوانك ورقم هاتفك مع شركة الشحن التي تحمل طردك فقط، ولا أحد غيرها.</p>
<h2>بيانات الدفع</h2>
<p>نقبل حاليًا الدفع عند الاستلام فقط، ولذلك لا نحتفظ بأي بيانات بطاقات إطلاقًا. وعند إضافة بوابة دفع مصرية، ستتولى البوابة بيانات البطاقة ولن تُخزَّن على خوادمنا أبدًا.</p>
<h2>ملفات تعريف الارتباط</h2>
<p>نستخدم ملف ارتباط للجلسة للاحتفاظ بسلة التسوق وتفضيل اللغة. ولا نضع أي ملفات للإعلانات أو التتبع عبر المواقع.</p>
<h2>حقوقك</h2>
<p>راسلنا على <a href="mailto:hello@bodastore.eg">hello@bodastore.eg</a> للاطلاع على بياناتك أو تصحيحها أو حذفها.</p>
HTML;
    }

    private function termsEn(): string
    {
        return <<<'HTML'
<h2>Prices and currency</h2>
<p>All prices are in Egyptian Pounds (EGP) and include applicable taxes. The price charged is the price shown at the moment you confirm your order.</p>
<h2>Orders</h2>
<p>An order is an offer to buy. We confirm it by changing the order status to Confirmed. If an item sells out between your order and our confirmation, we will contact you and cancel that line without charge.</p>
<h2>Product variation</h2>
<p>Handmade items vary in colour, finish and dimension within reasonable tolerance. Screens also render colour differently. Variation of this kind is not a defect.</p>
<h2>Coupons</h2>
<p>Coupons are single-use per customer unless stated otherwise, cannot be combined, and have no cash value.</p>
<h2>Liability</h2>
<p>Our liability for any order is limited to the amount paid for that order.</p>
<h2>Governing law</h2>
<p>These terms are governed by the laws of the Arab Republic of Egypt.</p>
HTML;
    }

    private function termsAr(): string
    {
        return <<<'HTML'
<h2>الأسعار والعملة</h2>
<p>جميع الأسعار بالجنيه المصري وشاملة الضرائب المستحقة. والسعر المُحصَّل هو السعر المعروض لحظة تأكيدك للطلب.</p>
<h2>الطلبات</h2>
<p>الطلب يُعد عرضًا للشراء، ونؤكده بتغيير حالته إلى «مؤكد». وإذا نفد منتج بين طلبك وتأكيدنا، سنتواصل معك ونلغي هذا البند دون أي رسوم.</p>
<h2>اختلاف المنتجات</h2>
<p>القطع المصنوعة يدويًا تتفاوت في اللون والتشطيب والمقاس ضمن حدود معقولة، كما تختلف الشاشات في عرض الألوان. وهذا التفاوت ليس عيبًا.</p>
<h2>الكوبونات</h2>
<p>الكوبونات للاستخدام مرة واحدة لكل عميل ما لم يُذكر خلاف ذلك، ولا يمكن الجمع بينها، وليست لها قيمة نقدية.</p>
<h2>حدود المسؤولية</h2>
<p>تقتصر مسؤوليتنا عن أي طلب على المبلغ المدفوع في ذلك الطلب.</p>
<h2>القانون الواجب التطبيق</h2>
<p>تخضع هذه الشروط لقوانين جمهورية مصر العربية.</p>
HTML;
    }
}
