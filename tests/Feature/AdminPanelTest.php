<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\CouponResource;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\ShippingMethodResource;
use App\Filament\Resources\StaffResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        app()->setLocale('en');
    }

    private function staff(string $role): User
    {
        return $this->user($role);
    }

    private function anOrder(): Order
    {
        [$governorate, $standard] = $this->shipping();
        app(CartService::class)->add($this->product(), null);

        return app(CheckoutService::class)->place(
            app(CartService::class)->current(),
            $this->orderData($governorate->id, $standard->id),
        );
    }

    private const PAGES = [
        '/admin', '/admin/products', '/admin/products/create', '/admin/categories', '/admin/orders',
        '/admin/coupons', '/admin/reviews', '/admin/customers', '/admin/staff', '/admin/newsletter-subscribers',
        '/admin/contact-messages', '/admin/banners', '/admin/pages', '/admin/faqs', '/admin/testimonials',
        '/admin/shipping-methods', '/admin/governorates', '/admin/settings',
    ];

    public function test_guests_and_customers_cannot_reach_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->staff('customer'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin', ['is_active' => false]))->get('/admin')->assertForbidden();
    }

    public function test_every_page_renders_for_an_administrator_in_both_languages(): void
    {
        $order = $this->anOrder();
        $admin = $this->staff('admin');
        $product = Product::first();
        $paths = [...self::PAGES, '/admin/orders/'.$order->order_number, ProductResource::getUrl('edit', ['record' => $product], false),
            '/admin/customers/'.$this->staff('customer')->id.'/edit', '/invoices/'.$order->order_number];

        foreach (['ar', 'en'] as $locale) {
            foreach ($paths as $path) {
                $response = $this->actingAs($admin)->get($path.'?lang='.$locale);
                $this->assertSame(200, $response->status(), "{$locale} {$path}");
            }
        }
    }

    public function test_roles_limit_what_staff_can_do(): void
    {
        $order = $this->anOrder();
        $staff = $this->staff('staff');
        $manager = $this->staff('manager');

        $this->actingAs($staff);
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/products/create')->assertForbidden();
        $this->get('/admin/coupons')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/invoices/'.$order->order_number)->assertOk();

        $this->actingAs($manager);
        $this->get('/admin/coupons')->assertOk();
        $this->get('/admin/staff')->assertForbidden();
        Livewire::test(ManageSettings::class)->call('save')->assertForbidden();

        $this->actingAs($this->staff('customer'));
        $this->get('/invoices/'.$order->order_number)->assertForbidden();
    }

    public function test_admin_can_create_and_edit_a_product_with_an_image(): void
    {
        $category = $this->category();
        $this->actingAs($this->staff('admin'));

        Livewire::test(ProductResource\Pages\CreateProduct::class)
            ->fillForm([
                'name_ar' => 'صينية', 'name_en' => 'Copper Tray', 'slug' => 'copper-tray', 'sku' => 'TRAY-1',
                'category_id' => $category->id, 'price' => 500, 'sale_price' => 400, 'stock_quantity' => 7,
                'images' => [['path' => [UploadedFile::fake()->image('tray.jpg', 800, 1000)], 'is_primary' => true]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::firstWhere('sku', 'TRAY-1');
        $this->assertSame(7, $product->stock_quantity);
        $image = $product->images()->firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists(preg_replace('/\.\w+$/', '.webp', $image->path));

        Livewire::test(ProductResource\Pages\EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['price' => 650])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(650, $product->refresh()->price);
        $this->assertSame(7, $product->stock_quantity);
    }

    public function test_non_image_uploads_and_bad_prices_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'));

        Livewire::test(ProductResource\Pages\CreateProduct::class)
            ->fillForm([
                'name_ar' => 'س', 'name_en' => 'X', 'slug' => 'x', 'sku' => 'X-1',
                'category_id' => $this->category()->id, 'price' => 100, 'sale_price' => 200,
                'images' => [['path' => [UploadedFile::fake()->create('shell.php', 5, 'application/x-php')]]],
            ])
            ->call('create')
            ->assertHasFormErrors(['sale_price']);

        $this->assertSame(0, Product::count());
    }

    public function test_stock_adjustments_are_logged(): void
    {
        $product = $this->product(['stock_quantity' => 4]);
        $admin = $this->staff('admin');
        $this->actingAs($admin);

        Livewire::test(ProductResource\Pages\ListProducts::class)
            ->callAction(TestAction::make('adjustStock')->table($product), ['quantity' => 12, 'note' => 'Delivery'])
            ->assertHasNoFormErrors();

        $this->assertSame(12, $product->refresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id, 'quantity_change' => 8, 'quantity_after' => 12,
            'user_id' => $admin->id, 'note' => 'Delivery',
        ]);
    }

    public function test_variants_can_be_added_and_duplicates_are_refused(): void
    {
        $product = $this->product();
        $option = $product->options()->create(['name_en' => 'Size', 'name_ar' => 'المقاس']);
        $small = $option->values()->create(['value_en' => 'S', 'value_ar' => 'ص']);
        $this->actingAs($this->staff('admin'));

        $manager = fn () => Livewire::test(ProductResource\RelationManagers\VariantsRelationManager::class, [
            'ownerRecord' => $product->refresh(),
            'pageClass' => ProductResource\Pages\EditProduct::class,
        ]);

        $manager()->callAction(TestAction::make('create')->table(), [
            'optionValues' => [$small->id], 'sku' => 'V-S', 'stock_quantity' => 6,
        ])->assertHasNoFormErrors();

        $product->refresh();
        $this->assertTrue($product->has_variants);
        $this->assertSame(6, $product->stock_quantity);

        $manager()->callAction(TestAction::make('create')->table(), [
            'optionValues' => [$small->id], 'sku' => 'V-S2', 'stock_quantity' => 1,
        ])->assertHasFormErrors(['optionValues']);
    }

    public function test_order_status_can_be_changed_and_history_is_kept(): void
    {
        $order = $this->anOrder();
        $admin = $this->staff('admin');
        $this->actingAs($admin);

        Livewire::test(OrderResource\Pages\ViewOrder::class, ['record' => $order->order_number])
            ->callAction('changeStatus', ['status' => OrderStatus::Confirmed->value, 'note' => 'Called'])
            ->assertHasNoFormErrors();

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id, 'to_status' => 'confirmed', 'user_id' => $admin->id,
        ]);

        // A transition the state machine does not allow is not offered.
        Livewire::test(OrderResource\Pages\ViewOrder::class, ['record' => $order->order_number])
            ->callAction('changeStatus', ['status' => OrderStatus::Delivered->value])
            ->assertHasFormErrors(['status']);

        Livewire::test(OrderResource\Pages\ListOrders::class)
            ->searchTable($order->order_number)->assertCanSeeTableRecords([$order])
            ->filterTable('status', OrderStatus::Pending->value)->assertCanNotSeeTableRecords([$order]);
    }

    public function test_categories_coupons_and_reviews_can_be_managed(): void
    {
        $this->actingAs($this->staff('admin'));

        Livewire::test(CategoryResource\Pages\ManageCategories::class)
            ->callAction('create', ['name_ar' => 'مرايا', 'name_en' => 'Mirrors', 'slug' => 'mirrors', 'sort_order' => 1])
            ->assertHasNoFormErrors();
        $category = Category::firstWhere('slug', 'mirrors');

        $this->product(['category_id' => $category->id]);
        $this->assertFalse(auth()->user()->can('delete', $category), 'a category with products is protected');

        Livewire::test(CouponResource\Pages\ManageCoupons::class)
            ->callAction('create', ['code' => 'eid20', 'type' => 'percentage', 'value' => 20])
            ->assertHasNoFormErrors();
        $this->assertSame('EID20', Coupon::firstOrFail()->code);

        Livewire::test(CouponResource\Pages\ManageCoupons::class)
            ->callAction('create', ['code' => 'TOOBIG', 'type' => 'percentage', 'value' => 150])
            ->assertHasFormErrors(['value']);

        $product = Product::first();
        $review = Review::create(['product_id' => $product->id, 'author_name' => 'A', 'rating' => 4, 'body' => 'Good']);

        Livewire::test(ReviewResource\Pages\ManageReviews::class)
            ->callAction(TestAction::make('approve')->table($review));

        $this->assertTrue($review->refresh()->is_approved);
        $this->assertSame(1, $product->refresh()->reviews_count);
    }

    public function test_customers_and_staff_are_listed_separately(): void
    {
        $admin = $this->staff('admin');
        $customer = $this->staff('customer');
        $this->actingAs($admin);

        Livewire::test(CustomerResource\Pages\ListCustomers::class)
            ->assertCanSeeTableRecords([$customer])->assertCanNotSeeTableRecords([$admin]);

        Livewire::test(CustomerResource\Pages\EditCustomer::class, ['record' => $customer->id])
            ->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($customer->refresh()->is_active);

        Livewire::test(StaffResource\Pages\ManageStaff::class)
            ->callAction('create', [
                'name' => 'New Staff', 'email' => 'staff@example.com', 'password' => 'a-long-password-1', 'role' => 'staff',
            ])
            ->assertHasNoFormErrors();
        $this->assertTrue(User::firstWhere('email', 'staff@example.com')->hasRole('staff'));
        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_settings_are_saved_and_reach_the_storefront(): void
    {
        Setting::set('store.name_ar', 'بودا ستور');
        Setting::set('store.name_en', 'BODA STORE');
        $this->actingAs($this->staff('admin'));

        Livewire::test(ManageSettings::class)
            ->fillForm(['shipping' => ['notice_en' => 'Eid delivery notice'], 'homepage' => ['newsletter_enabled' => false]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Eid delivery notice', Setting::get('shipping.notice_en'));
        $this->assertFalse(Setting::get('homepage.newsletter_enabled'));
        $this->get('/?lang=en')->assertSee('Eid delivery notice');
    }

    public function test_homepage_copy_and_the_seasonal_banner_are_editable(): void
    {
        Setting::set('store.name_ar', 'بودا ستور');
        Setting::set('store.name_en', 'BODA STORE');
        Setting::set('homepage.ramadan_section_enabled', '1', 'boolean');
        $category = $this->category(['slug' => 'ramadan-decorations']);
        $this->product(['category_id' => $category->id]);
        Banner::create(['placement' => 'promo', 'title_en' => 'Eid Offer Band', 'title_ar' => 'عرض العيد', 'is_active' => true]);
        $this->actingAs($this->staff('admin'));

        Livewire::test(ManageSettings::class)
            ->fillForm(['home' => ['intro_title_en' => 'Our own heading', 'stat_one_value_en' => '4']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/?lang=en')->assertSee('Our own heading')->assertSee('Eid Offer Band');
        $this->get('/?lang=ar')->assertDontSee('Our own heading')->assertSee('عرض العيد');
    }

    public function test_admin_sign_in_is_recorded_and_arabic_uses_the_brand_font(): void
    {
        $admin = $this->staff('admin');
        $this->assertNull($admin->last_login_at);

        auth()->login($admin);

        $this->assertNotNull($admin->refresh()->last_login_at);
        $this->get('/admin?lang=ar')->assertOk()->assertSee('--font-family:"Alexandria"', false);
        $this->get('/admin/settings?lang=ar')->assertOk()->assertSee('dir="ltr"', false);
    }

    public function test_every_link_the_panel_generates_to_a_record_opens(): void
    {
        $order = $this->anOrder();
        $product = Product::firstOrFail();
        $customer = $this->staff('customer');
        $method = ShippingMethod::firstOrFail();
        $this->actingAs($this->staff('admin'));

        $urls = [
            ProductResource::getUrl('edit', ['record' => $product]),
            OrderResource::getUrl('view', ['record' => $order]),
            CustomerResource::getUrl('edit', ['record' => $customer]),
            ShippingMethodResource::getUrl('edit', ['record' => $method]),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        // The list's own edit button, and where creating a product lands.
        Livewire::test(ProductResource\Pages\ListProducts::class)
            ->assertTableActionHasUrl('edit', $urls[0], $product);

        Livewire::test(ProductResource\Pages\CreateProduct::class)
            ->fillForm(['name_ar' => 'س', 'name_en' => 'Linked', 'slug' => 'linked', 'sku' => 'LINK-1',
                'category_id' => $product->category_id, 'price' => 10])
            ->call('create')
            ->assertRedirect(ProductResource::getUrl('edit', ['record' => Product::firstWhere('sku', 'LINK-1')]));

        $this->get(ProductResource::getUrl('edit', ['record' => Product::firstWhere('sku', 'LINK-1')]))->assertOk();
    }
}

