<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ReviewSeeder extends Seeder
{
    private const REVIEWS = [
        ['Mona Hassan', 'منى حسن', 5, 'Exactly as described', 'The weight of the fabric is what sold me. It hangs properly from day one, no steaming needed.'],
        ['Ahmed Saleh', 'أحمد صالح', 5, 'Worth the price', 'I compared three shops before ordering. This is the only one where the brass is actually solid.'],
        ['Dina Maher', 'دينا ماهر', 4, 'Beautiful, slightly darker than photos', 'The colour is a little deeper in person than on screen, which I actually prefer. One star off only for the wait.'],
        ['Karim Nabil', 'كريم نبيل', 5, 'Second order', 'Bought one, came back for two more. The finish is consistent across all three.'],
        ['Hala Ezzat', 'هالة عزت', 4, 'Good quality, packaging could improve', 'The piece arrived safely but the box had taken a beating. Product itself is excellent.'],
        ['Tarek Mostafa', 'طارق مصطفى', 5, 'Genuinely handmade', 'You can see the hammer marks. This is not factory work.'],
    ];

    public function run(): void
    {
        // A handful of real customer accounts so reviews and order history are attributable.
        $customers = collect([
            ['Mona Hassan', 'mona@example.com', '01011112222'],
            ['Ahmed Saleh', 'ahmed@example.com', '01022223333'],
            ['Dina Maher', 'dina@example.com', '01233334444'],
        ])->map(function (array $data) {
            $user = User::firstOrNew(['email' => $data[1]]);

            if (! $user->exists) {
                $user->fill([
                    'name' => $data[0],
                    'phone' => $data[2],
                    'password' => Hash::make(Str::password(16)),
                    'is_active' => true,
                    'locale' => 'ar',
                    'email_verified_at' => now(),
                ])->save();
                $user->assignRole(User::ROLE_CUSTOMER);
            }

            return $user;
        });

        $products = Product::with('reviews')->get();

        foreach ($products as $index => $product) {
            if ($product->reviews->isNotEmpty()) {
                continue;
            }

            $count = random_int(2, 4);

            for ($i = 0; $i < $count; $i++) {
                [$nameEn, $nameAr, $rating, $title, $body] = self::REVIEWS[($index + $i) % count(self::REVIEWS)];
                $user = $customers->get(($index + $i) % $customers->count());

                Review::create([
                    'product_id' => $product->id,
                    'user_id' => $i === 0 ? $user->id : null,
                    'author_name' => app()->getLocale() === 'ar' ? $nameAr : $nameEn,
                    'rating' => $rating,
                    'title' => $title,
                    'body' => $body,
                    'is_approved' => $i < $count - 1,     // one pending review per product for moderation testing
                    'is_verified_purchase' => $i === 0,
                    'created_at' => now()->subDays(random_int(1, 90)),
                ]);
            }

            $product->refreshReviewAggregates();
        }
    }
}
