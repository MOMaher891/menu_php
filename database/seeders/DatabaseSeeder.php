<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Item;
use App\Models\Offer;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Feedback;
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

        // === CRM SEED DATA ===
        
        // Customer 1: Ali Mansour (Gold Tier)
        $customer1 = Customer::create([
            'name' => 'Ali Mansour (علي منصور)',
            'phone' => '0501234567',
            'customer_tier' => 'Gold',
            'loyalty_points' => 450,
        ]);

        CustomerAddress::create([
            'customer_id' => $customer1->id,
            'address_line' => '123 Al-Tahlia St, Al-Andalus District',
            'city' => 'Jeddah',
            'state' => 'Makkah Region',
            'postal_code' => '23326',
            'is_default' => true,
        ]);

        CustomerAddress::create([
            'customer_id' => $customer1->id,
            'address_line' => '456 King Abdulaziz Rd, Al-Shaty District',
            'city' => 'Jeddah',
            'state' => 'Makkah Region',
            'postal_code' => '23613',
            'is_default' => false,
        ]);

        // Customer 1 - Order 1: Dine-in (Completed)
        $order1 = Order::create([
            'customer_id' => $customer1->id,
            'type' => 'dine_in',
            'status' => 'completed',
            'total_amount' => 72.00,
            'discount_amount' => 0.00,
            'tax_amount' => 6.00,
            'delivery_fee' => 0.00,
            'special_instructions' => 'No onions in the burger, please.',
            'floor_name' => 'First Floor',
            'table_number' => '12',
            'serving_captain' => 'Majed Al-Harbi',
            'created_at' => Carbon::now()->subDays(8)->setTime(19, 30, 0),
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'item_id' => $item1->id,
            'name' => 'Classic Beef Burger',
            'price' => 36.00, // standard 28.00 + double patty 8.00
            'quantity' => 1,
            'size' => 'Double Patty',
            'modifiers' => [['name' => 'Extra Cheese', 'price' => 2.00]],
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'item_id' => $item3->id,
            'name' => 'Mint Mojito',
            'price' => 20.00, // medium 16.00 + large 4.00
            'quantity' => 1,
            'size' => 'Large',
            'modifiers' => null,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'item_id' => $item4->id,
            'name' => 'Fresh Orange Juice',
            'price' => 12.00,
            'quantity' => 1,
            'size' => null,
            'modifiers' => null,
        ]);

        Payment::create([
            'order_id' => $order1->id,
            'amount' => 72.00,
            'payment_method' => 'card',
            'transaction_id' => 'TXN-90184712',
            'status' => 'paid',
        ]);

        Feedback::create([
            'customer_id' => $customer1->id,
            'order_id' => $order1->id,
            'rating_food_quality' => 5,
            'rating_service' => 5,
            'rating_cleanliness' => 4,
            'rating_atmosphere' => 5,
            'category' => 'compliment',
            'comment' => 'The double beef burger was outstanding! The meat was juicy and warm. The mint mojito was very refreshing. Highly recommended!',
            'attachments' => null,
            'resolution_status' => 'resolved',
            'created_at' => Carbon::now()->subDays(8)->setTime(20, 15, 0),
        ]);

        // Customer 1 - Order 2: Delivery (Completed)
        $order2 = Order::create([
            'customer_id' => $customer1->id,
            'type' => 'delivery',
            'status' => 'completed',
            'total_amount' => 110.00,
            'discount_amount' => 5.00,
            'tax_amount' => 10.00,
            'delivery_fee' => 15.00,
            'special_instructions' => 'Leave at the front door.',
            'delivery_address' => '123 Al-Tahlia St, Al-Andalus District, Jeddah',
            'assigned_driver' => 'Yousef Ghamdi',
            'delivery_time' => Carbon::now()->subDays(3)->setTime(21, 15, 0),
            'created_at' => Carbon::now()->subDays(3)->setTime(20, 30, 0),
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'item_id' => $item1->id,
            'name' => 'Classic Beef Burger',
            'price' => 28.00,
            'quantity' => 1,
            'size' => 'Standard',
            'modifiers' => null,
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'item_id' => $item2->id,
            'name' => 'Crispy Chicken Burger',
            'price' => 24.00,
            'quantity' => 2,
            'size' => 'Standard',
            'modifiers' => [['name' => 'Cheddar Cheese Slice', 'price' => 2.00]],
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'item_id' => $item5->id,
            'name' => 'Mozzarella Sticks',
            'price' => 18.00,
            'quantity' => 1,
            'size' => null,
            'modifiers' => null,
        ]);

        Payment::create([
            'order_id' => $order2->id,
            'amount' => 110.00,
            'payment_method' => 'wallet',
            'transaction_id' => 'TXN-4912048',
            'status' => 'paid',
        ]);


        // Customer 2: Sarah Al-Otaibi (Silver Tier)
        $customer2 = Customer::create([
            'name' => 'Sarah Al-Otaibi (سارة العتيبي)',
            'phone' => '0559876543',
            'customer_tier' => 'Silver',
            'loyalty_points' => 180,
        ]);

        CustomerAddress::create([
            'customer_id' => $customer2->id,
            'address_line' => '789 King Fahd Rd, Al-Olaya',
            'city' => 'Riyadh',
            'state' => 'Riyadh Region',
            'postal_code' => '12211',
            'is_default' => true,
        ]);

        // Customer 2 - Order 1: Delivery (Completed)
        $order3 = Order::create([
            'customer_id' => $customer2->id,
            'type' => 'delivery',
            'status' => 'completed',
            'total_amount' => 64.00,
            'discount_amount' => 0.00,
            'tax_amount' => 6.00,
            'delivery_fee' => 10.00,
            'special_instructions' => 'Please bring ketchup packets.',
            'delivery_address' => '789 King Fahd Rd, Al-Olaya, Riyadh',
            'assigned_driver' => 'Ahmed Salem',
            'delivery_time' => Carbon::now()->subDays(6)->setTime(14, 10, 0),
            'created_at' => Carbon::now()->subDays(6)->setTime(13, 20, 0),
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'item_id' => $item2->id,
            'name' => 'Crispy Chicken Burger',
            'price' => 24.00,
            'quantity' => 1,
            'size' => 'Standard',
            'modifiers' => null,
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'item_id' => $item5->id,
            'name' => 'Mozzarella Sticks',
            'price' => 18.00,
            'quantity' => 1,
            'size' => null,
            'modifiers' => null,
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'item_id' => $item4->id,
            'name' => 'Fresh Orange Juice',
            'price' => 12.00,
            'quantity' => 1,
            'size' => null,
            'modifiers' => null,
        ]);

        Payment::create([
            'order_id' => $order3->id,
            'amount' => 64.00,
            'payment_method' => 'cash',
            'transaction_id' => null,
            'status' => 'paid',
        ]);

        // Customer 2 - Order 2: Delivery (Refunded)
        $order4 = Order::create([
            'customer_id' => $customer2->id,
            'type' => 'delivery',
            'status' => 'refunded',
            'total_amount' => 45.00,
            'discount_amount' => 0.00,
            'tax_amount' => 5.00,
            'delivery_fee' => 10.00,
            'special_instructions' => 'Delivery as fast as possible!',
            'delivery_address' => '789 King Fahd Rd, Al-Olaya, Riyadh',
            'assigned_driver' => 'Ahmed Salem',
            'delivery_time' => null,
            'created_at' => Carbon::now()->subDays(1)->setTime(13, 0, 0),
        ]);

        OrderItem::create([
            'order_id' => $order4->id,
            'item_id' => $item6->id,
            'name' => 'Chocolate Soufflé',
            'price' => 20.00,
            'quantity' => 2,
            'size' => 'Standard',
            'modifiers' => [['name' => 'Vanilla Ice Cream Scoop', 'price' => 3.50]],
        ]);

        Payment::create([
            'order_id' => $order4->id,
            'amount' => 45.00,
            'payment_method' => 'card',
            'transaction_id' => 'TXN-2948104',
            'status' => 'refunded',
        ]);

        Feedback::create([
            'customer_id' => $customer2->id,
            'order_id' => $order4->id,
            'rating_food_quality' => 1,
            'rating_service' => 2,
            'rating_cleanliness' => 4,
            'rating_atmosphere' => 3,
            'category' => 'complaint',
            'comment' => 'The soufflé was completely cold and melted, and the driver took over an hour to deliver. I had to request a refund.',
            'attachments' => ['https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=400'], // melted soufflé placeholder
            'resolution_status' => 'resolved',
            'created_at' => Carbon::now()->subDays(1)->setTime(14, 30, 0),
        ]);


        // Customer 3: Mona Abdullah (Bronze Tier)
        $customer3 = Customer::create([
            'name' => 'Mona Abdullah (منى عبد الله)',
            'phone' => '0564433221',
            'customer_tier' => 'Bronze',
            'loyalty_points' => 30,
        ]);

        CustomerAddress::create([
            'customer_id' => $customer3->id,
            'address_line' => '555 Prince Sultan Rd',
            'city' => 'Jeddah',
            'state' => 'Makkah Region',
            'postal_code' => '23431',
            'is_default' => true,
        ]);

        // Customer 3 - Order 1: Takeaway (Completed)
        $order5 = Order::create([
            'customer_id' => $customer3->id,
            'type' => 'takeaway',
            'status' => 'completed',
            'total_amount' => 39.50,
            'discount_amount' => 5.00,
            'tax_amount' => 4.00,
            'delivery_fee' => 0.00,
            'special_instructions' => 'Add extra napkins.',
            'pickup_token' => 'T-89',
            'created_at' => Carbon::now()->setTime(11, 0, 0),
        ]);

        OrderItem::create([
            'order_id' => $order5->id,
            'item_id' => $item6->id,
            'name' => 'Chocolate Soufflé',
            'price' => 23.50, // standard 20.00 + vanilla scoop 3.50
            'quantity' => 1,
            'size' => 'Standard',
            'modifiers' => [['name' => 'Vanilla Ice Cream Scoop', 'price' => 3.50]],
        ]);

        OrderItem::create([
            'order_id' => $order5->id,
            'item_id' => $item3->id,
            'name' => 'Mint Mojito',
            'price' => 16.00,
            'quantity' => 1,
            'size' => 'Medium',
            'modifiers' => null,
        ]);

        Payment::create([
            'order_id' => $order5->id,
            'amount' => 39.50,
            'payment_method' => 'card',
            'transaction_id' => 'TXN-7391039',
            'status' => 'paid',
        ]);

        Feedback::create([
            'customer_id' => $customer3->id,
            'order_id' => $order5->id,
            'rating_food_quality' => 4,
            'rating_service' => 4,
            'rating_cleanliness' => 4,
            'rating_atmosphere' => 4,
            'category' => 'suggestion',
            'comment' => 'It would be great to have sugar-free options for the mojitos and other fresh juices!',
            'attachments' => null,
            'resolution_status' => 'pending',
            'created_at' => Carbon::now()->setTime(12, 10, 0),
        ]);

        // === 5. SEED ERP MODULES DATA ===
        // Raw Materials
        $mat1 = \App\Models\RawMaterial::create([
            'name' => 'Beef Patty (150g)',
            'unit' => 'pcs',
            'cost_price' => 4.50,
            'current_stock' => 120.000,
            'low_stock_threshold' => 20.000,
        ]);

        $mat2 = \App\Models\RawMaterial::create([
            'name' => 'Burger Buns',
            'unit' => 'pcs',
            'cost_price' => 0.80,
            'current_stock' => 150.000,
            'low_stock_threshold' => 30.000,
        ]);

        $mat3 = \App\Models\RawMaterial::create([
            'name' => 'Cheddar Cheese Slices',
            'unit' => 'pcs',
            'cost_price' => 0.50,
            'current_stock' => 200.000,
            'low_stock_threshold' => 40.000,
        ]);

        $mat4 = \App\Models\RawMaterial::create([
            'name' => 'Coffee Beans',
            'unit' => 'kg',
            'cost_price' => 22.00,
            'current_stock' => 4.500,
            'low_stock_threshold' => 5.000, // Low stock alert!
        ]);

        $mat5 = \App\Models\RawMaterial::create([
            'name' => 'Fresh Mint Leaves',
            'unit' => 'g',
            'cost_price' => 0.05,
            'current_stock' => 500.000,
            'low_stock_threshold' => 100.000,
        ]);

        // Recipes / BOM
        \App\Models\Recipe::create([
            'item_id' => $item1->id,
            'raw_material_id' => $mat1->id,
            'quantity' => 1.000,
        ]);

        \App\Models\Recipe::create([
            'item_id' => $item1->id,
            'raw_material_id' => $mat2->id,
            'quantity' => 1.000,
        ]);

        \App\Models\Recipe::create([
            'item_id' => $item1->id,
            'raw_material_id' => $mat3->id,
            'quantity' => 1.000,
        ]);

        \App\Models\Recipe::create([
            'item_id' => $item3->id,
            'raw_material_id' => $mat5->id,
            'quantity' => 15.000,
        ]);

        // Suppliers & Purchases
        $supplier1 = \App\Models\Supplier::create([
            'name' => 'Al-Marai Dairy & Meats',
            'company_name' => 'Al-Marai Foods Co.',
            'phone' => '0112345678',
            'email' => 'orders@almarai-foods.com',
            'address' => 'Industrial Area Phase 2, Riyadh',
            'balance' => 450.00,
            'notes' => 'Primary meat & dairy supplier.',
        ]);

        $supplier2 = \App\Models\Supplier::create([
            'name' => 'Fresh Produce Trading',
            'company_name' => 'Al-Bustan Farms',
            'phone' => '0129876543',
            'email' => 'sales@albustan.sa',
            'address' => 'Central Market, Jeddah',
            'balance' => 0.00,
            'notes' => 'Daily fresh vegetables & herbs.',
        ]);

        $purchase1 = \App\Models\Purchase::create([
            'invoice_number' => 'INV-88912',
            'supplier_id' => $supplier1->id,
            'total_amount' => 1250.00,
            'paid_amount' => 800.00,
            'payment_status' => 'partial',
            'purchase_date' => Carbon::now()->subDays(5),
            'notes' => 'Weekly meat and cheese delivery.',
        ]);

        \App\Models\PurchaseItem::create([
            'purchase_id' => $purchase1->id,
            'raw_material_id' => $mat1->id,
            'quantity' => 200.000,
            'unit_cost' => 4.50,
            'subtotal' => 900.00,
        ]);

        \App\Models\PurchaseItem::create([
            'purchase_id' => $purchase1->id,
            'raw_material_id' => $mat3->id,
            'quantity' => 700.000,
            'unit_cost' => 0.50,
            'subtotal' => 350.00,
        ]);

        // Floors & Tables
        $floor1 = \App\Models\Floor::create([
            'name' => 'Main Dining Hall (الصال الرئيسية)',
            'floor_number' => 1,
            'is_active' => true,
        ]);

        $floor2 = \App\Models\Floor::create([
            'name' => 'Family Terrace (جناح العائلات)',
            'floor_number' => 2,
            'is_active' => true,
        ]);

        \App\Models\Table::create(['floor_id' => $floor1->id, 'table_number' => 'T-01', 'capacity' => 2, 'status' => 'available']);
        \App\Models\Table::create(['floor_id' => $floor1->id, 'table_number' => 'T-02', 'capacity' => 4, 'status' => 'busy']);
        \App\Models\Table::create(['floor_id' => $floor1->id, 'table_number' => 'T-03', 'capacity' => 4, 'status' => 'reserved']);
        \App\Models\Table::create(['floor_id' => $floor1->id, 'table_number' => 'T-04', 'capacity' => 6, 'status' => 'available']);

        \App\Models\Table::create(['floor_id' => $floor2->id, 'table_number' => 'VIP-1', 'capacity' => 8, 'status' => 'available']);
        \App\Models\Table::create(['floor_id' => $floor2->id, 'table_number' => 'VIP-2', 'capacity' => 10, 'status' => 'busy']);

        // Shift & Expenses
        $user = User::first();
        $shift = \App\Models\Shift::create([
            'user_id' => $user->id,
            'opened_at' => Carbon::now()->subHours(4),
            'opening_float' => 150.00,
            'expected_cash' => 470.00,
            'cash_sales' => 350.00,
            'card_sales' => 620.00,
            'total_expenses' => 30.00,
            'variance' => 0.00,
            'status' => 'open',
            'notes' => 'Day Shift Cashier',
        ]);

        \App\Models\Expense::create([
            'shift_id' => $shift->id,
            'user_id' => $user->id,
            'title' => 'Fresh Mint & Lemons',
            'category' => 'Supplies',
            'amount' => 30.00,
            'notes' => 'Bought from local market for drinks bar.',
        ]);

        $this->call(FinancialSeeder::class);
    }
}

