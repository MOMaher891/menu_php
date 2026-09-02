<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryAdjustment;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RawMaterial;
use App\Models\Recipe;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosOfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $cashier;
    protected Category $category;
    protected Item $burgerItem;
    protected Item $drinkItem;
    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashier = User::factory()->create([
            'role' => 'cashier',
        ]);

        $this->shift = Shift::create([
            'user_id' => $this->cashier->id,
            'opened_at' => now()->subHours(2),
            'opening_float' => 500.00,
            'status' => 'open',
        ]);

        $this->category = Category::create([
            'name' => ['en' => 'Main', 'ar' => 'الرئيسية'],
            'is_active' => true,
            'order_index' => 1,
        ]);

        $this->burgerItem = Item::create([
            'category_id' => $this->category->id,
            'name' => ['en' => 'Classic Burger', 'ar' => 'برجر كلاسيك'],
            'price' => 120.00,
            'is_available' => true,
        ]);

        $this->drinkItem = Item::create([
            'category_id' => $this->category->id,
            'name' => ['en' => 'Cola', 'ar' => 'كولا'],
            'price' => 30.00,
            'is_available' => true,
        ]);
    }

    /**
     * Test bulk syncing offline orders successfully into MySQL DB.
     */
    public function test_can_bulk_sync_offline_orders_successfully(): void
    {
        $this->actingAs($this->cashier);

        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();
        $pastTime1 = Carbon::now()->subMinutes(30)->toISOString();
        $pastTime2 = Carbon::now()->subMinutes(15)->toISOString();

        $payload = [
            'orders' => [
                [
                    'client_uuid' => $uuid1,
                    'shift_id' => $this->shift->id,
                    'type' => 'dine_in',
                    'customer_name' => 'John Doe',
                    'customer_phone' => '01011112222',
                    'payment_method' => 'Cash',
                    'created_at' => $pastTime1,
                    'items' => [
                        [
                            'item_id' => $this->burgerItem->id,
                            'name' => 'Classic Burger',
                            'price' => 120.00,
                            'quantity' => 2,
                            'size' => 'Large',
                            'modifiers' => ['Extra Cheese'],
                        ],
                    ],
                ],
                [
                    'client_uuid' => $uuid2,
                    'shift_id' => $this->shift->id,
                    'type' => 'takeaway',
                    'payment_method' => 'Visa/Mastercard',
                    'created_at' => $pastTime2,
                    'items' => [
                        [
                            'item_id' => $this->drinkItem->id,
                            'name' => 'Cola',
                            'price' => 30.00,
                            'quantity' => 1,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson(route('admin.pos.sync'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'synced_count' => 2,
            'processed_uuids' => [$uuid1, $uuid2],
        ]);

        // Verify Order 1 in DB
        $order1 = Order::where('client_uuid', $uuid1)->first();
        $this->assertNotNull($order1);
        $this->assertEquals(240.00, (float) $order1->total_amount);
        $this->assertEquals('dine_in', $order1->type);
        $this->assertEquals($this->shift->id, $order1->shift_id);
        $this->assertCount(1, $order1->items);
        $this->assertEquals('Classic Burger', $order1->items->first()->name);
        $this->assertEquals(2, $order1->items->first()->quantity);
        $this->assertEquals('Large', $order1->items->first()->size);
        $this->assertEquals(['Extra Cheese'], $order1->items->first()->modifiers);

        // Verify Customer was created
        $customer = Customer::where('phone', '01011112222')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('John Doe', $customer->name);
        $this->assertEquals($customer->id, $order1->customer_id);

        // Verify Order 2 in DB
        $order2 = Order::where('client_uuid', $uuid2)->first();
        $this->assertNotNull($order2);
        $this->assertEquals(30.00, (float) $order2->total_amount);
        $this->assertEquals('takeaway', $order2->type);
        $this->assertNotNull($order2->pickup_token);

        // Verify Payments created
        $this->assertDatabaseHas('payments', [
            'order_id' => $order1->id,
            'payment_method' => 'Cash',
            'amount' => 240.00,
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order2->id,
            'payment_method' => 'Visa/Mastercard',
            'amount' => 30.00,
        ]);
    }

    /**
     * Test idempotency prevents duplicate orders on repeated sync submissions.
     */
    public function test_idempotency_prevents_duplicate_orders(): void
    {
        $this->actingAs($this->cashier);

        $uuid = (string) Str::uuid();
        $payload = [
            'orders' => [
                [
                    'client_uuid' => $uuid,
                    'shift_id' => $this->shift->id,
                    'type' => 'dine_in',
                    'payment_method' => 'Cash',
                    'created_at' => now()->toISOString(),
                    'items' => [
                        [
                            'item_id' => $this->burgerItem->id,
                            'name' => 'Classic Burger',
                            'price' => 120.00,
                            'quantity' => 1,
                        ],
                    ],
                ],
            ],
        ];

        // 1st sync submission
        $firstResponse = $this->postJson(route('admin.pos.sync'), $payload);
        $firstResponse->assertStatus(200);
        $firstResponse->assertJson([
            'success' => true,
            'synced_count' => 1,
            'processed_uuids' => [$uuid],
        ]);

        $this->assertEquals(1, Order::where('client_uuid', $uuid)->count());

        // 2nd sync submission with identical payload
        $secondResponse = $this->postJson(route('admin.pos.sync'), $payload);
        $secondResponse->assertStatus(200);
        $secondResponse->assertJson([
            'success' => true,
            'synced_count' => 0,
            'processed_uuids' => [$uuid],
        ]);

        // Still exactly 1 order in database
        $this->assertEquals(1, Order::where('client_uuid', $uuid)->count());
    }

    /**
     * Test inventory raw material stocks decrement properly upon offline order sync.
     */
    public function test_inventory_decrements_properly_on_sync(): void
    {
        $this->actingAs($this->cashier);

        // Create raw material with 50 units stock
        $beefPatty = RawMaterial::create([
            'name' => 'Beef Patty',
            'unit' => 'pcs',
            'current_stock' => 50.00,
            'low_stock_threshold' => 10.00,
        ]);

        // Create recipe (1 burger requires 2 beef patties)
        Recipe::create([
            'item_id' => $this->burgerItem->id,
            'raw_material_id' => $beefPatty->id,
            'quantity' => 2.00,
        ]);

        $uuid = (string) Str::uuid();
        $payload = [
            'orders' => [
                [
                    'client_uuid' => $uuid,
                    'shift_id' => $this->shift->id,
                    'type' => 'dine_in',
                    'payment_method' => 'Cash',
                    'created_at' => now()->toISOString(),
                    'items' => [
                        [
                            'item_id' => $this->burgerItem->id,
                            'name' => 'Classic Burger',
                            'price' => 120.00,
                            'quantity' => 4, // 4 burgers * 2 patties = 8 patties deducted
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson(route('admin.pos.sync'), $payload);
        $response->assertStatus(200);

        $beefPatty->refresh();
        // 50 - 8 = 42
        $this->assertEquals(42.00, (float) $beefPatty->current_stock);

        // Check InventoryAdjustment log
        $this->assertDatabaseHas('inventory_adjustments', [
            'raw_material_id' => $beefPatty->id,
            'type' => 'order_deduction',
            'quantity' => -8.00,
        ]);
    }

    /**
     * Test Order model auto-generates client_uuid if not explicitly provided.
     */
    public function test_order_auto_generates_client_uuid_if_missing(): void
    {
        $order = Order::create([
            'type' => 'dine_in',
            'status' => 'in_kitchen',
            'total_amount' => 100.00,
        ]);

        $this->assertNotEmpty($order->client_uuid);
        $this->assertTrue(Str::isUuid($order->client_uuid));
    }

    /**
     * Test cashier shift sales update accurately on the stored shift_id.
     */
    public function test_shift_sales_increment_on_bound_shift(): void
    {
        $this->actingAs($this->cashier);

        $initialCash = (float) $this->shift->cash_sales;
        $initialCard = (float) $this->shift->card_sales;

        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        $payload = [
            'orders' => [
                [
                    'client_uuid' => $uuid1,
                    'shift_id' => $this->shift->id,
                    'type' => 'dine_in',
                    'payment_method' => 'Cash',
                    'created_at' => now()->toISOString(),
                    'items' => [
                        [
                            'item_id' => $this->burgerItem->id,
                            'name' => 'Classic Burger',
                            'price' => 100.00,
                            'quantity' => 1,
                        ],
                    ],
                ],
                [
                    'client_uuid' => $uuid2,
                    'shift_id' => $this->shift->id,
                    'type' => 'takeaway',
                    'payment_method' => 'Card',
                    'created_at' => now()->toISOString(),
                    'items' => [
                        [
                            'item_id' => $this->burgerItem->id,
                            'name' => 'Classic Burger',
                            'price' => 100.00,
                            'quantity' => 1,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson(route('admin.pos.sync'), $payload);
        $response->assertStatus(200);

        $this->shift->refresh();
        $this->assertEquals($initialCash + 100.00, (float) $this->shift->cash_sales);
        $this->assertEquals($initialCash + 100.00, (float) $this->shift->expected_cash);
        $this->assertEquals($initialCard + 100.00, (float) $this->shift->card_sales);
    }
}
