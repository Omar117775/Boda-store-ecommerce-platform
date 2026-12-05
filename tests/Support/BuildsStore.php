<?php

namespace Tests\Support;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

trait BuildsStore
{
    protected function category(array $attributes = []): Category
    {
        return Category::create($attributes + [
            'slug' => 'cat-'.Str::lower(Str::random(8)),
            'name_en' => 'Lanterns',
            'name_ar' => 'فوانيس',
            'is_active' => true,
        ]);
    }

    protected function product(array $attributes = []): Product
    {
        $key = Str::lower(Str::random(8));

        return Product::create($attributes + [
            'category_id' => $attributes['category_id'] ?? $this->category()->id,
            'sku' => 'SKU-'.$key,
            'slug' => 'product-'.$key,
            'name_en' => 'Brass Lantern '.$key,
            'name_ar' => 'فانوس نحاس '.$key,
            'price' => 1000,
            'stock_quantity' => 10,
            'is_active' => true,
        ])->refresh();
    }

    protected function variant(Product $product, array $attributes = []): ProductVariant
    {
        if (! $product->has_variants) {
            $product->update(['has_variants' => true, 'stock_quantity' => 0]);
        }

        return ProductVariant::create($attributes + [
            'product_id' => $product->id,
            'sku' => 'VAR-'.Str::random(8),
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
    }

    /** Cairo at 50 EGP standard (free over 3500) and 150 EGP express (never free). */
    protected function shipping(): array
    {
        $governorate = Governorate::create(['code' => 'CAI', 'name_en' => 'Cairo', 'name_ar' => 'القاهرة', 'is_active' => true]);

        $standard = ShippingMethod::create([
            'code' => 'standard', 'name_en' => 'Standard', 'name_ar' => 'عادي',
            'base_cost' => 70, 'free_shipping_threshold' => 3500, 'sort_order' => 1, 'is_active' => true,
        ]);
        $standard->rates()->create(['governorate_id' => $governorate->id, 'cost' => 50]);

        $express = ShippingMethod::create([
            'code' => 'express', 'name_en' => 'Express', 'name_ar' => 'سريع',
            'base_cost' => 150, 'sort_order' => 2, 'is_active' => true,
        ]);

        return [$governorate, $standard->load('rates'), $express];
    }

    protected function coupon(array $attributes = []): Coupon
    {
        return Coupon::create($attributes + [
            'code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'is_active' => true,
        ]);
    }

    protected function user(?string $role = null, array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['is_active' => true, 'phone' => '01012345678'])->refresh();

        if ($role) {
            $user->assignRole(Role::findOrCreate($role, 'web'));
        }

        return $user;
    }

    protected function orderData(int $governorateId, int $methodId, array $override = []): array
    {
        return $override + [
            'customer_name' => 'Mona Hassan',
            'customer_email' => 'mona@example.com',
            'customer_phone' => '01012345678',
            'governorate_id' => $governorateId,
            'city' => 'Maadi',
            'street_address' => '12 Road 9',
            'shipping_method_id' => $methodId,
            'payment_method' => 'cod',
        ];
    }
}
