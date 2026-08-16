<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Item;
use App\Models\Offer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Default Admin User
        User::create([
            'name' => 'Gourmet Admin',
            'email' => 'admin@menu.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. Create Categories
        $categoriesData = [
            [
                'name' => ['en' => 'Burgers', 'ar' => 'برجر'],
                'order_index' => 1,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Drinks', 'ar' => 'مشروبات'],
                'order_index' => 2,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Appetizers', 'ar' => 'مقبلات'],
                'order_index' => 3,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Desserts', 'ar' => 'حلويات'],
                'order_index' => 4,
                'is_active' => true,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[] = Category::create($cat);
        }

        // 3. Create Items
        // Burgers
        $item1 = Item::create([
            'category_id' => $categories[0]->id,
            'name' => ['en' => 'Classic Beef Burger', 'ar' => 'برجر لحم كلاسيك'],
            'description' => [
                'en' => 'Premium grilled beef patty with lettuce, tomatoes, cheese, and our special signature sauce.',
                'ar' => 'شريحة لحم بقري مشوية ممتازة مع الخس، الطماطم، الجبن، وصلصتنا المميزة.'
            ],
            'price' => 28.00,
            'is_available' => true,
            'options' => [
                'sizes' => [
                    ['name' => ['en' => 'Standard', 'ar' => 'عادي'], 'price' => 0],
                    ['name' => ['en' => 'Double Patty', 'ar' => 'شريحتين لحم'], 'price' => 8.00]
                ],
                'extras' => [
                    ['name' => ['en' => 'Extra Cheese', 'ar' => 'جبنة إضافية'], 'price' => 2.00],
                    ['name' => ['en' => 'Crispy Bacon', 'ar' => 'لحم بقري مقدد'], 'price' => 4.00]
                ]
            ]
        ]);

        $item2 = Item::create([
            'category_id' => $categories[0]->id,
            'name' => ['en' => 'Crispy Chicken Burger', 'ar' => 'برجر دجاج مقرمش'],
            'description' => [
                'en' => 'Golden fried chicken breast, cheddar cheese, spicy jalapeno, and garlic mayo sauce.',
                'ar' => 'صدر دجاج مقلي ذهبي، جبن شيدر، هالابينو حار، وصلصة مايونيز بالثوم.'
            ],
            'price' => 24.00,
            'is_available' => true,
            'options' => [
                'sizes' => [
                    ['name' => ['en' => 'Standard', 'ar' => 'عادي'], 'price' => 0]
                ],
                'extras' => [
                    ['name' => ['en' => 'Extra Spicy Sauce', 'ar' => 'صلصة حارة إضافية'], 'price' => 1.50],
                    ['name' => ['en' => 'Cheddar Cheese Slice', 'ar' => 'شريحة جبن شيدر'], 'price' => 2.00]
                ]
            ]
        ]);

        // Drinks
        $item3 = Item::create([
            'category_id' => $categories[1]->id,
            'name' => ['en' => 'Mint Mojito', 'ar' => 'موهيتو نعناع'],
            'description' => [
                'en' => 'Refreshing blend of lime, fresh mint leaves, cane sugar, and carbonated soda over ice.',
                'ar' => 'مزيج منعش من الليمون وأوراق النعناع الطازجة وسكر القصب والصودا الفوارة مع الثلج.'
            ],
            'price' => 16.00,
            'is_available' => true,
            'options' => [
                'sizes' => [
                    ['name' => ['en' => 'Medium', 'ar' => 'وسط'], 'price' => 0],
                    ['name' => ['en' => 'Large', 'ar' => 'كبير'], 'price' => 4.00]
                ]
            ]
        ]);

        $item4 = Item::create([
            'category_id' => $categories[1]->id,
            'name' => ['en' => 'Fresh Orange Juice', 'ar' => 'عصير برتقال طازج'],
            'description' => [
                'en' => '100% natural, freshly squeezed orange juice served chilled.',
                'ar' => 'عصير برتقال طبيعي ١٠٠٪ معصور طازجاً ويقدم بارداً.'
            ],
            'price' => 12.00,
            'is_available' => true,
        ]);

        // Appetizers
        $item5 = Item::create([
            'category_id' => $categories[2]->id,
            'name' => ['en' => 'Mozzarella Sticks', 'ar' => 'اصابع الموزاريلا'],
            'description' => [
                'en' => 'Six pieces of crispy breaded mozzarella cheese sticks served with marinara dip.',
                'ar' => 'ستة قطع من أصابع جبنة الموزاريلا المقرمشة والمغطاة بفتات الخبز تقدم مع صلصة المارينارا.'
            ],
            'price' => 18.00,
            'is_available' => true,
        ]);

        // Desserts
        $item6 = Item::create([
            'category_id' => $categories[3]->id,
            'name' => ['en' => 'Chocolate Soufflé', 'ar' => 'سوفليه الشوكولاتة'],
            'description' => [
                'en' => 'Warm, rich chocolate cake with a molten lava center, served with powdered sugar.',
                'ar' => 'كعكة الشوكولاتة الدافئة والغنية مع مركز الشوكولاتة السائلة، تقدم مع السكر الناعم.'
            ],
            'price' => 20.00,
            'is_available' => true,
            'options' => [
                'sizes' => [
                    ['name' => ['en' => 'Standard', 'ar' => 'عادي'], 'price' => 0]
                ],
                'extras' => [
                    ['name' => ['en' => 'Vanilla Ice Cream Scoop', 'ar' => 'كرة آيس كريم فانيليا'], 'price' => 3.50]
                ]
            ]
        ]);

        // 4. Create Scheduled Offers
        // Active Percentage Offer (20% OFF on Classic Beef Burger)
        Offer::create([
            'item_id' => $item1->id,
            'title' => ['en' => 'Weekend Special 20% OFF', 'ar' => 'خصم نهاية الأسبوع 20%'],
            'discount_percentage' => 20,
            'discounted_price' => null,
            'start_date' => Carbon::now()->subDays(2),
            'end_date' => Carbon::now()->addDays(5),
            'is_active' => true,
        ]);

        // Active Flat Price Offer (12.00 SR flat for Mint Mojito)
        Offer::create([
            'item_id' => $item3->id,
            'title' => ['en' => 'Summer Happy Hour Offer', 'ar' => 'عرض ساعة السعادة للصيف'],
            'discount_percentage' => null,
            'discounted_price' => 12.00,
            'start_date' => Carbon::now()->subHours(12),
            'end_date' => Carbon::now()->addHours(12),
            'is_active' => true,
        ]);

        // Inactive Future Offer (Scheduled to start in a month)
        Offer::create([
            'item_id' => $item6->id,
            'title' => ['en' => 'Next Month Sweet Promo', 'ar' => 'عرض الحلويات للشهر القادم'],
            'discount_percentage' => 15,
            'discounted_price' => null,
            'start_date' => Carbon::now()->addMonth(),
            'end_date' => Carbon::now()->addMonth()->addDays(7),
            'is_active' => true,
        ]);
    }
}
